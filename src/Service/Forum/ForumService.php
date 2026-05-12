<?php

namespace App\Service\Forum;

use App\Entity\Forum\Comment;
use App\Entity\Forum\Post;
use App\Entity\Forum\Rating;
use App\Entity\Forum\Reaction;
use App\Entity\Utilisateur\User;
use App\Repository\Forum\CommentRepository;
use App\Repository\Forum\PostRepository;
use App\Repository\Forum\RatingRepository;
use App\Repository\Utilisateur\UserRepository;
use App\Service\Messages\MessagingService;
use App\Service\Shared\MediaPathResolver;
use App\Service\Shared\SocialUploadStorage;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class ForumService
{
    public function __construct(
        private readonly ?PostRepository $postRepository = null,
        private readonly ?CommentRepository $commentRepository = null,
        private readonly ?UserRepository $userRepository = null,
        private readonly ?EntityManagerInterface $entityManager = null,
        private readonly ?ReactionService $reactionService = null,
        private readonly ?SocialUploadStorage $uploadStorage = null,
        private readonly ?MediaPathResolver $mediaPathResolver = null,
        private readonly ?MessagingService $messagingService = null,
        private readonly ?ContentFilterService $contentFilter = null,
    ) {
    }

    /**
     * @return array{posts: array<int, array<string, mixed>>, commentsByPost: array<int, array<int, array<string, mixed>>>, shareUsers: array<int, array<string, mixed>>}
     */
    public function buildFeed(?User $viewer): array
    {
        $posts = $this->postRepository->findFeed();

        return [
            'posts' => $this->mapFeedPosts($posts, $viewer),
            'commentsByPost' => $this->buildCommentsByPost($posts, $viewer),
            'shareUsers' => $viewer instanceof User
                ? $this->mapUsers($this->userRepository->findAllExcept((int) $viewer->getId()))
                : [],
        ];
    }

    /**
     * @return array{post: array<string, mixed>, comments: array<int, array<string, mixed>>, shareUsers: array<int, array<string, mixed>>}|null
     */
    public function buildPostDetail(int $postId, ?User $viewer): ?array
    {
        $post = $this->postRepository->findOneWithAuthor($postId);
        if (!$post instanceof Post) {
            return null;
        }

        $postStats = $this->reactionService->statsForTarget(Reaction::TARGET_POST, (int) $post->getId(), $viewer);
        $postReactors = $this->reactionService->buildReactorsMap(Reaction::TARGET_POST, [(int) $post->getId()]);

        $comments = $this->commentRepository->findByPostOrdered($post);
        $commentIds = array_values(array_filter(array_map(
            static fn (Comment $comment): int => (int) $comment->getId(),
            $comments
        )));
        $commentStats = $this->reactionService->buildStatsMap(Reaction::TARGET_COMMENT, $commentIds, $viewer);

        return [
            'post' => $this->mapPost(
                $post,
                $postStats,
                $postReactors[(int) $post->getId()] ?? [],
                $this->buildRatingData($post, $viewer)
            ),
            'comments' => $this->buildCommentTrees($comments, $commentStats)[(int) $post->getId()] ?? [],
            'shareUsers' => $viewer instanceof User
                ? $this->mapUsers($this->userRepository->findAllExcept((int) $viewer->getId()))
                : [],
        ];
    }

    /**
     * @return array{author: User, posts: array<int, array<string, mixed>>}
     */
    public function buildFeedByAuthor(User $author, ?User $viewer): array
    {
        $posts = $this->postRepository->findFeedByAuthor($author);
        $mappedPosts = $this->mapFeedPosts($posts, $viewer);
        $commentsCountByPost = $this->countCommentsByPost($posts);

        return [
            'author' => $author,
            'posts' => array_map(
                static fn (array $post): array => $post + [
                    'comments_count' => $commentsCountByPost[(int) ($post['id'] ?? 0)] ?? 0,
                ],
                $mappedPosts
            ),
        ];
    }

    public function createPost(Post $post, User $author, ?UploadedFile $imageFile): ?string
    {
        try {
            $this->validate($post);
        } catch (\InvalidArgumentException $e) {
            return $e->getMessage();
        }

        $validatedContent = $this->filterTextContent(
            $post->getContent(),
            500,
            'Le contenu ne peut pas etre vide.',
            'Le contenu doit contenir au moins 4 caracteres.',
            'Le contenu ne doit pas depasser 500 caracteres.',
            'Contenu inapproprie detecte. Veuillez modifier votre publication.',
            4
        );

        if (isset($validatedContent['error'])) {
            return $validatedContent['error'];
        }

        $post
            ->setUser($author)
            ->setContent($validatedContent['content']);

        if ($imageFile instanceof UploadedFile) {
            $post->setImagePath($this->uploadStorage->store($imageFile, 'posts'));
        }

        $this->entityManager->persist($post);
        $this->entityManager->flush();

        return null;
    }

    public function validate(Post $post): bool
    {
        $content = trim((string) $post->getContent());
        
        if (empty($content)) {
            throw new \InvalidArgumentException('Le contenu est obligatoire');
        }

        if (mb_strlen($content) < 4) {
            throw new \InvalidArgumentException('Le contenu doit contenir au moins 4 caracteres');
        }

        return true;
    }

    public function updatePost(Post $post, ?UploadedFile $imageFile, bool $removeImage): ?string
    {
        $validatedContent = $this->filterTextContent(
            $post->getContent(),
            500,
            'Le contenu ne peut pas etre vide.',
            'Le contenu doit contenir au moins 4 caracteres.',
            'Le contenu ne doit pas depasser 500 caracteres.',
            'Contenu inapproprie detecte. Veuillez modifier votre publication.',
            4
        );

        if (isset($validatedContent['error'])) {
            return $validatedContent['error'];
        }

        $post->setContent($validatedContent['content']);

        if ($removeImage) {
            $this->uploadStorage->remove($post->getImagePath(), 'posts');
            $post->setImagePath(null);
        }

        if ($imageFile instanceof UploadedFile) {
            $previousPath = $post->getImagePath();
            $post->setImagePath($this->uploadStorage->store($imageFile, 'posts'));
            $this->uploadStorage->remove($previousPath, 'posts');
        }

        $this->entityManager->flush();

        return null;
    }

    public function deletePost(Post $post): void
    {
        $comments = $this->commentRepository->findByPostOrdered($post);
        $commentIds = array_values(array_filter(array_map(
            static fn (Comment $comment): int => (int) $comment->getId(),
            $comments
        )));

        $this->reactionService->deleteTargets(Reaction::TARGET_POST, [(int) $post->getId()]);
        $this->reactionService->deleteTargets(Reaction::TARGET_COMMENT, $commentIds);
        $this->uploadStorage->remove($post->getImagePath(), 'posts');

        $this->entityManager->remove($post);
        $this->entityManager->flush();
    }

    public function createComment(Post $post, User $author, string $content, ?int $parentCommentId = null): Comment|string
    {
        $validatedContent = $this->filterTextContent(
            $content,
            1000,
            'Le contenu ne peut pas etre vide.',
            null,
            'Le contenu ne doit pas depasser 1000 caracteres.',
            'Contenu inapproprie detecte. Veuillez modifier votre commentaire.'
        );

        if (isset($validatedContent['error'])) {
            return $validatedContent['error'];
        }

        $comment = new Comment();
        $comment
            ->setPost($post)
            ->setUser($author)
            ->setContent($validatedContent['content']);

        if ($parentCommentId) {
            $parentComment = $this->commentRepository->find($parentCommentId);
            if (
                !$parentComment instanceof Comment
                || (int) $parentComment->getPost()?->getId() !== (int) $post->getId()
            ) {
                return 'Commentaire parent invalide.';
            }

            $comment->setParentComment($parentComment);
        }

        $this->entityManager->persist($comment);
        $this->entityManager->flush();

        return $comment;
    }

    public function updateComment(Comment $comment, string $content): Comment|string
    {
        $validatedContent = $this->filterTextContent(
            $content,
            1000,
            'Le contenu ne peut pas etre vide.',
            null,
            'Le contenu ne doit pas depasser 1000 caracteres.',
            'Contenu inapproprie detecte. Veuillez modifier votre commentaire.'
        );

        if (isset($validatedContent['error'])) {
            return $validatedContent['error'];
        }

        $comment->setContent($validatedContent['content']);
        $this->entityManager->flush();

        return $comment;
    }

    public function deleteComment(Comment $comment): void
    {
        $threadIds = $this->commentRepository->findThreadIds($comment);
        if ($threadIds === []) {
            return;
        }

        $this->reactionService->deleteTargets(Reaction::TARGET_COMMENT, $threadIds);
        rsort($threadIds, SORT_NUMERIC);

        foreach ($threadIds as $commentId) {
            $threadComment = $this->commentRepository->find((int) $commentId);
            if ($threadComment instanceof Comment) {
                $this->entityManager->remove($threadComment);
            }
        }

        $this->entityManager->flush();
    }

    /**
     * @param User[] $receivers
     *
     * @return array{sharedCount: int, errors: array<int, string>}
     */
    public function sharePost(Post $post, ?User $sender, array $receivers, ?string $note = null): array
    {
        if (!$sender instanceof User || !$sender->getId()) {
            return [
                'sharedCount' => 0,
                'errors' => ['Utilisateur introuvable.'],
            ];
        }

        return $this->messagingService->sharePost($post, $sender, $receivers, $note);
    }

    /**
     * @param Post[] $posts
     *
     * @return array<int, array<string, mixed>>
     */
    private function mapFeedPosts(array $posts, ?User $viewer): array
    {
        $postIds = array_values(array_filter(array_map(
            static fn (Post $post): int => (int) $post->getId(),
            $posts
        )));

        $postStats = $this->reactionService->buildStatsMap(Reaction::TARGET_POST, $postIds, $viewer);
        $postReactors = $this->reactionService->buildReactorsMap(Reaction::TARGET_POST, $postIds);
        $ratingMap = $this->buildRatingMap($posts, $viewer);

        return array_map(function (Post $post) use ($postStats, $postReactors, $ratingMap): array {
            $postId = (int) $post->getId();

            return $this->mapPost(
                $post,
                $postStats[$postId] ?? [],
                $postReactors[$postId] ?? [],
                $ratingMap[$postId] ?? []
            );
        }, $posts);
    }

    /**
     * @param Post[] $posts
     *
     * @return array<int, array<int, array<string, mixed>>>
     */
    private function buildCommentsByPost(array $posts, ?User $viewer): array
    {
        $postIds = array_values(array_filter(array_map(
            static fn (Post $post): int => (int) $post->getId(),
            $posts
        )));
        if ($postIds === []) {
            return [];
        }

        $comments = $this->commentRepository->findByPostIds($postIds);
        $commentIds = array_values(array_filter(array_map(
            static fn (Comment $comment): int => (int) $comment->getId(),
            $comments
        )));
        $commentStats = $this->reactionService->buildStatsMap(Reaction::TARGET_COMMENT, $commentIds, $viewer);

        return $this->buildCommentTrees($comments, $commentStats);
    }

    /**
     * @param Post[] $posts
     *
     * @return array<int, int>
     */
    private function countCommentsByPost(array $posts): array
    {
        $postIds = array_values(array_filter(array_map(
            static fn (Post $post): int => (int) $post->getId(),
            $posts
        )));
        if ($postIds === []) {
            return [];
        }

        $counts = [];
        foreach ($this->commentRepository->findByPostIds($postIds) as $comment) {
            $postId = (int) $comment->getPost()?->getId();
            if ($postId <= 0) {
                continue;
            }

            $counts[$postId] = ($counts[$postId] ?? 0) + 1;
        }

        return $counts;
    }

    /**
     * @param Post[] $posts
     *
     * @return array<int, array{average: float, count: int, user_rating: int}>
     */
    private function buildRatingMap(array $posts, ?User $viewer): array
    {
        /** @var RatingRepository $ratingRepository */
        $ratingRepository = $this->entityManager->getRepository(Rating::class);
        $ratingMap = [];

        foreach ($posts as $post) {
            $postId = (int) $post->getId();
            if ($postId <= 0) {
                continue;
            }

            $ratingMap[$postId] = $this->buildRatingData($post, $viewer, $ratingRepository);
        }

        return $ratingMap;
    }

    /**
     * @return array{average: float, count: int, user_rating: int}
     */
    private function buildRatingData(Post $post, ?User $viewer, ?RatingRepository $ratingRepository = null): array
    {
        /** @var RatingRepository $ratingRepository */
        $ratingRepository ??= $this->entityManager->getRepository(Rating::class);

        return [
            'average' => $ratingRepository->findAverageForPost((int) $post->getId()),
            'count' => $post->getRatings()->count(),
            'user_rating' => $viewer instanceof User ? $this->getUserRatingValue($post, $viewer) : 0,
        ];
    }

    private function getUserRatingValue(Post $post, User $user): int
    {
        foreach ($post->getRatings() as $rating) {
            if ((int) $rating->getUser()->getId() === (int) $user->getId()) {
                return (int) $rating->getValue();
            }
        }

        return 0;
    }

    private function filterTextContent(
        string $content,
        int $maxLength,
        string $emptyMessage,
        ?string $tooShortMessage,
        string $tooLongMessage,
        string $blockedMessage,
        ?int $minLength = null,
    ): array {
        $cleanContent = trim(strip_tags($content));
        if ($cleanContent === '') {
            return ['error' => $emptyMessage];
        }

        if (null !== $minLength) {
            try {
                $this->validateContentLength($cleanContent, $minLength);
            } catch (\InvalidArgumentException) {
                return ['error' => $tooShortMessage ?? $emptyMessage];
            }
        }

        $filterResult = $this->contentFilter->filterContent($cleanContent);
        if (($filterResult['action'] ?? null) === 'block') {
            return ['error' => $blockedMessage];
        }

        if (($filterResult['action'] ?? null) === 'replace') {
            $cleanContent = (string) ($filterResult['filteredContent'] ?? $cleanContent);
        }

        if (mb_strlen($cleanContent) > $maxLength) {
            return ['error' => $tooLongMessage];
        }

        return ['content' => $cleanContent];
    }

    private function validateContentLength(string $content, int $minLength): void
    {
        if (mb_strlen($content) < $minLength) {
            throw new \InvalidArgumentException(sprintf('Le contenu est trop court (min %d).', $minLength));
        }
    }

    /**
     * @param Comment[] $comments
     * @param array<int, array{reaction_counts: array<string, int>, current_reaction: ?string, reactions_total: int}> $statsMap
     *
     * @return array<int, array<int, array<string, mixed>>>
     */
    private function buildCommentTrees(array $comments, array $statsMap): array
    {
        $byPost = [];
        $nodes = [];

        foreach ($comments as $comment) {
            $commentId = (int) $comment->getId();
            $postId = (int) $comment->getPost()?->getId();
            if ($commentId <= 0 || $postId <= 0) {
                continue;
            }

            $nodes[$commentId] = [
                'id' => $commentId,
                'post_id' => $postId,
                'user_id' => (int) $comment->getUser()?->getId(),
                'username' => trim((string) $comment->getUser()?->getUsername()) ?: 'Utilisateur',
                'content' => $comment->getContent(),
                'created_at' => $comment->getCreatedAt()?->format('Y-m-d H:i:s') ?? '',
                'parent_comment_id' => $comment->getParentComment()?->getId(),
                'reaction_counts' => $statsMap[$commentId]['reaction_counts'] ?? [],
                'current_reaction' => $statsMap[$commentId]['current_reaction'] ?? null,
                'reactions_total' => $statsMap[$commentId]['reactions_total'] ?? 0,
                'children' => [],
            ];

            $byPost[$postId] ??= [];
        }

        foreach ($nodes as $commentId => $node) {
            $postId = (int) $node['post_id'];
            $parentId = (int) ($node['parent_comment_id'] ?? 0);

            if ($parentId > 0 && isset($nodes[$parentId])) {
                $nodes[$parentId]['children'][] = &$nodes[$commentId];
            } else {
                $byPost[$postId][] = &$nodes[$commentId];
            }
        }

        return $byPost;
    }

    /**
     * @param User[] $users
     *
     * @return array<int, array{id: int, username: string, email: string}>
     */
    private function mapUsers(array $users): array
    {
        $mapped = [];

        foreach ($users as $user) {
            if (!$user instanceof User || !$user->getId()) {
                continue;
            }

            $mapped[] = [
                'id' => (int) $user->getId(),
                'username' => trim((string) $user->getUsername()) ?: 'Utilisateur',
                'email' => trim((string) $user->getEmail()),
            ];
        }

        return $mapped;
    }

    /**
     * @param array<string, mixed> $stats
     * @param array<int, array<string, mixed>> $reactors
     * @param array{average?: float, count?: int, user_rating?: int} $ratingData
     *
     * @return array<string, mixed>
     */
    private function mapPost(Post $post, array $stats = [], array $reactors = [], array $ratingData = []): array
    {
        return [
            'id' => (int) $post->getId(),
            'user_id' => (int) $post->getUser()?->getId(),
            'username' => trim((string) $post->getUser()?->getUsername()) ?: 'Utilisateur inconnu',
            'user_photo_url' => $this->resolveUserPhotoUrl($post->getUser()),
            'content' => $post->getContent(),
            'created_at' => $post->getCreatedAt()?->format('Y-m-d H:i:s') ?? '',
            'image_path' => $post->getImagePath(),
            'image_url' => $this->mediaPathResolver->publicUrl($post->getImagePath(), 'posts'),
            'sentiment' => $post->getSentiment(),
            'sentiment_label' => $post->getSentimentLabel(),
            'emotion_type' => $post->getEmotionType(),
            'emotion_label' => $post->getEmotionLabel(),
            'emotion_emoji' => $post->getEmotionEmoji(),
            'reaction_counts' => $stats['reaction_counts'] ?? array_fill_keys(array_keys($this->reactionService->getDefinitions()), 0),
            'current_reaction' => $stats['current_reaction'] ?? null,
            'reactions_total' => $stats['reactions_total'] ?? 0,
            'reactors' => $this->mapReactors($reactors),
            'average_rating' => round((float) ($ratingData['average'] ?? 0), 1),
            'ratings_count' => (int) ($ratingData['count'] ?? 0),
            'user_rating' => (int) ($ratingData['user_rating'] ?? 0),
        ];
    }

    private function resolveUserPhotoUrl(?User $user): string
    {
        $path = trim((string) $user?->getPhotoProfil());
        if ($path === '') {
            return '';
        }

        return str_starts_with($path, 'http')
            ? $path
            : $this->mediaPathResolver->publicUrl($path, 'profiles');
    }

    /**
     * @param array<int, array<string, mixed>> $reactors
     *
     * @return array<int, array<string, mixed>>
     */
    private function mapReactors(array $reactors): array
    {
        $definitions = $this->reactionService->getDefinitions();
        $mapped = [];

        foreach ($reactors as $reactor) {
            $type = (string) ($reactor['reaction_type'] ?? Reaction::REACTION_LIKE);
            $definition = $definitions[$type] ?? $definitions[Reaction::REACTION_LIKE];

            $mapped[] = [
                'user_id' => (int) ($reactor['user_id'] ?? 0),
                'username' => trim((string) ($reactor['username'] ?? 'Utilisateur')),
                'photo_url' => $this->resolveUserPhotoUrlFromPath((string) ($reactor['photo_path'] ?? '')),
                'reaction_type' => $type,
                'reaction_label' => $definition['label'] ?? 'Like',
                'reaction_emoji' => $definition['emoji'] ?? 'Like',
            ];
        }

        return $mapped;
    }

    private function resolveUserPhotoUrlFromPath(string $rawPath): string
    {
        $path = trim($rawPath);
        if ($path === '') {
            return '';
        }

        return str_starts_with($path, 'http')
            ? $path
            : $this->mediaPathResolver->publicUrl($path, 'profiles');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function buildAdminPosts(): array
    {
        $posts = $this->postRepository->findBy([], ['createdAt' => 'DESC']);
        
        return array_map(function (Post $post): array {
            return [
                'id' => (int) $post->getId(),
                'content' => $post->getContent(),
                'username' => $post->getUser()?->getUsername() ?: 'Inconnu',
                'created_at' => $post->getCreatedAt(),
                'image_path' => $post->getImagePath(),
            ];
        }, $posts);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function buildAdminComments(): array
    {
        $comments = $this->commentRepository->findBy([], ['createdAt' => 'DESC']);

        return array_map(function (Comment $comment): array {
            return [
                'id' => (int) $comment->getId(),
                'content' => $comment->getContent(),
                'username' => $comment->getUser()?->getUsername() ?: 'Inconnu',
                'created_at' => $comment->getCreatedAt(),
                'post_id' => $comment->getPost()?->getId(),
            ];
        }, $comments);
    }
}
