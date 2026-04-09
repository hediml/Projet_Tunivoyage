<?php

namespace App\Service\Forum;

use App\Entity\Forum\Comment;
use App\Entity\Forum\Post;
use App\Entity\Forum\Reaction;
use App\Entity\User;
use App\Repository\Forum\CommentRepository;
use App\Repository\Forum\PostRepository;
use App\Repository\UserRepository;
use App\Service\Messages\MessagingService;
use App\Service\Shared\MediaPathResolver;
use App\Service\Shared\SocialUploadStorage;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final class ForumService
{
    public function __construct(
        private readonly PostRepository $postRepository,
        private readonly CommentRepository $commentRepository,
        private readonly UserRepository $userRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly ReactionService $reactionService,
        private readonly SocialUploadStorage $uploadStorage,
        private readonly MediaPathResolver $mediaPathResolver,
        private readonly MessagingService $messagingService,
    ) {
    }

    /**
     * @return array{posts: array<int, array<string, mixed>>, commentsByPost: array<int, array<int, array<string, mixed>>>, shareUsers: array<int, array<string, mixed>>}
     */
    public function buildFeed(?User $viewer): array
    {
        $posts = $this->postRepository->findFeed();
        $postIds = array_values(array_filter(array_map(static fn (Post $post): int => (int) $post->getId(), $posts)));
        $postStats = $this->reactionService->buildStatsMap(Reaction::TARGET_POST, $postIds, $viewer);
        $postReactors = $this->reactionService->buildReactorsMap(Reaction::TARGET_POST, $postIds);

        $comments = $this->commentRepository->findByPostIds($postIds);
        $commentIds = array_values(array_filter(array_map(static fn (Comment $comment): int => (int) $comment->getId(), $comments)));
        $commentStats = $this->reactionService->buildStatsMap(Reaction::TARGET_COMMENT, $commentIds, $viewer);

        $commentsByPost = [];
        foreach ($this->buildCommentTrees($comments, $commentStats) as $postId => $tree) {
            $commentsByPost[$postId] = $tree;
        }

        return [
            'posts' => array_map(
                fn (Post $post): array => $this->mapPost(
                    $post,
                    $postStats[(int) $post->getId()] ?? [],
                    $postReactors[(int) $post->getId()] ?? []
                ),
                $posts
            ),
            'commentsByPost' => $commentsByPost,
            'shareUsers' => $viewer instanceof User ? $this->mapUsers($this->userRepository->findAllExcept((int) $viewer->getId())) : [],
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
        $commentIds = array_values(array_filter(array_map(static fn (Comment $comment): int => (int) $comment->getId(), $comments)));
        $commentStats = $this->reactionService->buildStatsMap(Reaction::TARGET_COMMENT, $commentIds, $viewer);

        return [
            'post' => $this->mapPost($post, $postStats, $postReactors[(int) $post->getId()] ?? []),
            'comments' => $this->buildCommentTrees($comments, $commentStats)[(int) $post->getId()] ?? [],
            'shareUsers' => $viewer instanceof User ? $this->mapUsers($this->userRepository->findAllExcept((int) $viewer->getId())) : [],
        ];
    }

    /**
     * @return array{author: array<string, mixed>, posts: array<int, array<string, mixed>>}
     */
    public function buildFeedByAuthor(User $author, ?User $viewer): array
    {
        $posts = $this->postRepository->findFeedByAuthor($author);
        $postIds = array_values(array_filter(array_map(static fn (Post $post): int => (int) $post->getId(), $posts)));
        $postStats = $this->reactionService->buildStatsMap(Reaction::TARGET_POST, $postIds, $viewer);
        $postReactors = $this->reactionService->buildReactorsMap(Reaction::TARGET_POST, $postIds);
        $comments = $this->commentRepository->findByPostIds($postIds);

        $commentsCountByPost = array_fill_keys($postIds, 0);
        foreach ($comments as $comment) {
            $postId = (int) $comment->getPost()?->getId();
            if ($postId > 0) {
                $commentsCountByPost[$postId] = (int) (($commentsCountByPost[$postId] ?? 0) + 1);
            }
        }

        $mappedPosts = array_map(
            fn (Post $post): array => $this->mapPost(
                $post,
                $postStats[(int) $post->getId()] ?? [],
                $postReactors[(int) $post->getId()] ?? []
            ),
            $posts
        );

        foreach ($mappedPosts as &$mappedPost) {
            $mappedPost['comments_count'] = $commentsCountByPost[(int) ($mappedPost['id'] ?? 0)] ?? 0;
        }
        unset($mappedPost);

        return [
            'author' => [
                'id' => (int) $author->getId(),
                'username' => trim((string) $author->getUsername()) ?: 'Utilisateur',
                'photo_url' => $this->resolveUserPhotoUrl($author),
            ],
            'posts' => $mappedPosts,
        ];
    }

    public function createPost(Post $post, User $author, ?UploadedFile $imageFile): void
    {
        $post->setUser($author);
        $post->setSentiment($post->getSentiment());

        if ($imageFile instanceof UploadedFile) {
            $post->setImagePath($this->uploadStorage->store($imageFile, 'posts'));
        }

        $this->entityManager->persist($post);
        $this->entityManager->flush();
    }

    public function updatePost(Post $post, ?UploadedFile $imageFile, bool $removeImage): void
    {
        if ($removeImage) {
            $this->uploadStorage->remove($post->getImagePath(), 'posts');
            $post->setImagePath(null);
        }

        if ($imageFile instanceof UploadedFile) {
            $previousImage = $post->getImagePath();
            $post->setImagePath($this->uploadStorage->store($imageFile, 'posts'));
            $this->uploadStorage->remove($previousImage, 'posts');
        }

        $this->entityManager->flush();
    }

    public function deletePost(Post $post): void
    {
        $comments = $this->commentRepository->findByPostOrdered($post);
        $commentIds = array_values(array_filter(array_map(static fn (Comment $comment): int => (int) $comment->getId(), $comments)));

        $this->reactionService->deleteTargets(Reaction::TARGET_POST, [(int) $post->getId()]);
        $this->reactionService->deleteTargets(Reaction::TARGET_COMMENT, $commentIds);
        $this->uploadStorage->remove($post->getImagePath(), 'posts');

        $this->entityManager->remove($post);
        $this->entityManager->flush();
    }

    public function createComment(Post $post, User $author, string $content, ?int $parentCommentId = null): Comment|string
    {
        $comment = new Comment();
        $comment
            ->setPost($post)
            ->setUser($author)
            ->setContent($content);

        if ('' === $comment->getContent()) {
            return 'Le contenu ne peut pas etre vide.';
        }

        if (mb_strlen($comment->getContent()) > 1000) {
            return 'Le contenu ne doit pas depasser 1000 caracteres.';
        }

        if ($parentCommentId) {
            $parentComment = $this->commentRepository->find($parentCommentId);
            if (!$parentComment instanceof Comment || (int) $parentComment->getPost()?->getId() !== (int) $post->getId()) {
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
        $comment->setContent($content);

        if ('' === $comment->getContent()) {
            return 'Le contenu ne peut pas etre vide.';
        }

        if (mb_strlen($comment->getContent()) > 1000) {
            return 'Le contenu ne doit pas depasser 1000 caracteres.';
        }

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

        // Supprime les descendants avant les parents (id plus eleve = cree plus tard).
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
    public function sharePost(Post $post, User $sender, array $receivers, ?string $note = null): array
    {
        return $this->messagingService->sharePost($post, $sender, $receivers, $note);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function buildAdminPosts(): array
    {
        return array_map(fn (Post $post): array => $this->mapPost($post), $this->postRepository->findFeed());
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function buildAdminComments(): array
    {
        $rows = $this->commentRepository->findAllForAdminRows();

        return array_map(static function (array $row): array {
            $postContent = trim((string) ($row['postContent'] ?? ''));
            if ($postContent !== '' && mb_strlen($postContent) > 80) {
                $postContent = mb_substr($postContent, 0, 80).'...';
            }

            return [
                'id' => (int) ($row['id'] ?? 0),
                'post_id' => (int) ($row['postId'] ?? 0),
                'user_id' => (int) ($row['userId'] ?? 0),
                'username' => trim((string) ($row['username'] ?? 'Utilisateur')) ?: 'Utilisateur',
                'content' => (string) ($row['content'] ?? ''),
                'post_content' => $postContent,
                'created_at' => $row['createdAt'] instanceof \DateTimeInterface
                    ? $row['createdAt']->format('Y-m-d H:i:s')
                    : (string) ($row['createdAt'] ?? ''),
            ];
        }, $rows);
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
                'reaction_counts' => $statsMap[$commentId]['reaction_counts'] ?? array_fill_keys(array_keys($this->reactionService->getDefinitions()), 0),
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
                continue;
            }

            $byPost[$postId][] = &$nodes[$commentId];
        }

        return $byPost;
    }

    /**
     * @param array{reaction_counts?: array<string, int>, current_reaction?: ?string, reactions_total?: int} $stats
     * @param array<int, array{user_id: int, username: string, photo_path: string, reaction_type: string}> $reactors
     *
     * @return array<string, mixed>
     */
    private function mapPost(Post $post, array $stats = [], array $reactors = []): array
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
        ];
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

    private function resolveUserPhotoUrl(?User $user): string
    {
        return $this->resolveUserPhotoUrlFromPath((string) $user?->getPhotoProfil());
    }

    /**
     * @param array<int, array{user_id: int, username: string, photo_path: string, reaction_type: string}> $reactors
     *
     * @return array<int, array{user_id: int, username: string, photo_url: string, reaction_type: string, reaction_label: string, reaction_emoji: string}>
     */
    private function mapReactors(array $reactors): array
    {
        $definitions = $this->reactionService->getDefinitions();
        $mapped = [];

        foreach ($reactors as $reactor) {
            $reactionType = (string) ($reactor['reaction_type'] ?? Reaction::REACTION_LIKE);
            $definition = $definitions[$reactionType] ?? $definitions[Reaction::REACTION_LIKE];

            $mapped[] = [
                'user_id' => (int) ($reactor['user_id'] ?? 0),
                'username' => trim((string) ($reactor['username'] ?? 'Utilisateur')) ?: 'Utilisateur',
                'photo_url' => $this->resolveUserPhotoUrlFromPath((string) ($reactor['photo_path'] ?? '')),
                'reaction_type' => $reactionType,
                'reaction_label' => (string) ($definition['label'] ?? 'Like'),
                'reaction_emoji' => (string) ($definition['emoji'] ?? ''),
            ];
        }

        return $mapped;
    }

    private function resolveUserPhotoUrlFromPath(string $rawPath): string
    {
        $userPhotoPath = trim($rawPath);
        if ($userPhotoPath === '') {
            return '';
        }

        if (preg_match('#^https?://#i', $userPhotoPath)) {
            return $userPhotoPath;
        }

        return $this->mediaPathResolver->publicUrl($userPhotoPath, 'profiles');
    }
}
