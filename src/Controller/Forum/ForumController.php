<?php

namespace App\Controller\Forum;

use App\Entity\Forum\Comment;
use App\Entity\Forum\Post;
use App\Entity\Forum\Reaction;
use App\Entity\Utilisateur\User;
use App\Form\Forum\CommentType;
use App\Form\Forum\PostType;
use App\Repository\Utilisateur\UserRepository;
use App\Service\Forum\ForumService;
use App\Service\Forum\ReactionService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\HttpClient\HttpClientInterface;

#[Route('/forum')]
final class ForumController extends AbstractController
{
    public function __construct(
        private readonly HttpClientInterface $client,
    ) {
    }

    #[Route('/', name: 'app_forum_index', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function index(
        Request $request,
        ForumService $forumService,
        #[CurrentUser] ?User $viewer,
    ): Response {
        if (!$viewer instanceof User) {
            return $this->redirectToRoute('app_login');
        }
        if ($this->isGranted('ROLE_ADMIN')) {
            return $this->redirectToRoute('app_admin_forum_posts');
        }

        return $this->renderIndexPage($request, $forumService, $viewer, $this->createForm(PostType::class, new Post(), [
            'include_sentiment' => true,
            'sentiment_as_bar' => true,
        ]));
    }

    #[Route('/', name: 'app_forum_create', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function create(
        Request $request,
        ForumService $forumService,
        #[CurrentUser] ?User $viewer,
    ): Response {
        if (!$viewer instanceof User) {
            return $this->redirectToRoute('app_login');
        }

        $post = new Post();
        $form = $this->createForm(PostType::class, $post, [
            'include_sentiment' => true,
            'sentiment_as_bar' => true,
        ]);
        $form->handleRequest($request);

        if ($this->isGranted('ROLE_ADMIN')) {
            $this->addFlash('error', 'Les administrateurs ne peuvent pas publier de messages.');

            return $this->redirectToRoute('app_admin_forum_posts');
        }

        if ($form->isSubmitted() && $form->isValid()) {
            $originalContent = (string) $post->getContent();
            $correctedContent = $originalContent;

            try {
                $aiController = new AiCorrectionController($this->client);
                $aiResponse = $aiController->correct(new Request([], ['content' => $originalContent]));

                if ($aiResponse->getStatusCode() === Response::HTTP_OK) {
                    $aiData = json_decode($aiResponse->getContent(), true);
                    if (($aiData['success'] ?? false) === true && ($aiData['changes'] ?? false)) {
                        $correctedContent = (string) ($aiData['corrected'] ?? $originalContent);
                    }
                }
            } catch (\Throwable) {
                $correctedContent = $originalContent;
            }

            $post->setContent($correctedContent);

            $result = $forumService->createPost($post, $viewer, $form->get('imageFile')->getData());
            if (is_string($result)) {
                $this->addFlash('error', $result);

                return $this->renderIndexPage($request, $forumService, $viewer, $form);
            }

            $this->addFlash('success', 'Publication ajoutee avec succes.');

            return $this->redirectToRoute('app_forum_index');
        }

        return $this->renderIndexPage($request, $forumService, $viewer, $form);
    }

    #[Route('/feed-ajax', name: 'app_forum_feed_ajax', methods: ['GET'])]
    public function feedAjax(
        ForumService $forumService,
        #[CurrentUser] ?User $viewer,
    ): Response {
        if (!$viewer instanceof User) {
            return new Response('', Response::HTTP_UNAUTHORIZED);
        }

        $payload = $forumService->buildFeed($viewer);

        return $this->render('forum/_feed_items.html.twig', [
            'posts' => $payload['posts'],
            'comments_by_post' => $payload['commentsByPost'],
            'current_user' => $viewer,
            'reaction_definitions' => \App\Entity\Forum\Reaction::getDefinitions(),
            'is_admin' => $this->isGranted('ROLE_ADMIN'),
            'share_users' => $payload['share_users'] ?? [],
        ]);
    }

    #[Route('/{id}', name: 'app_forum_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_USER')]
    public function show(
        Request $request,
        int $id,
        ForumService $forumService,
        #[CurrentUser] ?User $viewer,
    ): Response {
        $payload = $forumService->buildPostDetail($id, $viewer);
        if ($payload === null) {
            throw $this->createNotFoundException();
        }

        return $this->render('forum/show.html.twig', [
            'post' => $payload['post'],
            'comments' => $payload['comments'],
            'share_users' => $payload['shareUsers'],
            'current_user' => $viewer,
            'is_admin' => $this->isGranted('ROLE_ADMIN'),
            'reaction_definitions' => Reaction::getDefinitions(),
            'return_to' => $request->getRequestUri(),
        ]);
    }

    #[Route('/user/{id}/posts', name: 'app_forum_user_posts', methods: ['GET'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_USER')]
    public function userPosts(
        int $id,
        ForumService $forumService,
        UserRepository $userRepository,
        #[CurrentUser] ?User $viewer,
    ): Response {
        $author = $userRepository->find($id);
        if (!$author instanceof User) {
            throw $this->createNotFoundException('Utilisateur introuvable.');
        }

        $payload = $forumService->buildFeedByAuthor($author, $viewer);

        return $this->render('forum/user_posts.html.twig', [
            'author' => $payload['author'],
            'posts' => $payload['posts'],
            'current_user' => $viewer,
            'is_admin' => $this->isGranted('ROLE_ADMIN'),
            'reaction_definitions' => Reaction::getDefinitions(),
        ]);
    }

    #[Route('/{id}/edit', name: 'app_forum_edit', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_USER')]
    public function edit(
        Request $request,
        Post $post,
        ForumService $forumService,
        #[CurrentUser] ?User $viewer,
    ): Response {
        if (!$this->canManagePost($post, $viewer)) {
            $this->addFlash('error', 'Vous ne pouvez pas modifier cette publication.');

            return $this->redirectToRoute('app_forum_index');
        }

        $returnTo = $this->safeReturnPath(
            (string) $request->query->get('return_to', $request->request->get('return_to', '')),
            $this->generateUrl('app_forum_show', ['id' => $post->getId()])
        );

        $form = $this->createForm(PostType::class, $post, [
            'include_sentiment' => true,
            'sentiment_as_bar' => true,
            'allow_remove_image' => $post->getImagePath() !== null,
            'placeholder' => 'Modifiez votre experience...',
            'rows' => 6,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $result = $forumService->updatePost(
                $post,
                $form->get('imageFile')->getData(),
                $form->has('removeImage') && (bool) $form->get('removeImage')->getData()
            );

            if (is_string($result)) {
                $this->addFlash('error', $result);

                return $this->redirect($returnTo);
            }

            $this->addFlash('success', 'Publication mise a jour avec succes.');

            return $this->redirect($returnTo);
        }

        return $this->render('forum/edit.html.twig', [
            'post' => $post,
            'post_form' => $form,
            'return_to' => $returnTo,
            'current_user' => $viewer,
            'is_admin' => $this->isGranted('ROLE_ADMIN'),
        ]);
    }

    #[Route('/{id}/delete', name: 'app_forum_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_USER')]
    public function delete(
        Request $request,
        Post $post,
        ForumService $forumService,
        #[CurrentUser] ?User $viewer,
    ): RedirectResponse {
        if (!$this->canManagePost($post, $viewer)) {
            $this->addFlash('error', 'Vous ne pouvez pas supprimer cette publication.');

            return $this->redirectToRoute('app_forum_index');
        }

        if ($this->isCsrfTokenValid('delete_forum_post_' . $post->getId(), (string) $request->request->get('_token'))) {
            $forumService->deletePost($post);
            $this->addFlash('success', 'Publication supprimee avec succes.');
        }

        return $this->redirectToRoute('app_forum_index');
    }

    #[Route('/{id}/react', name: 'app_forum_post_react', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_USER')]
    public function reactPost(
        Request $request,
        Post $post,
        ReactionService $reactionService,
        #[CurrentUser] ?User $viewer,
    ): RedirectResponse {
        if ($viewer instanceof User) {
            $result = $reactionService->toggle(
                Reaction::TARGET_POST,
                (int) $post->getId(),
                $viewer,
                (string) $request->request->get('reaction', Reaction::REACTION_LIKE)
            );

            if (is_string($result)) {
                $this->addFlash('error', $result);
            }
        }

        return $this->redirect($this->safeReturnPath(
            (string) $request->request->get('return_to', ''),
            $this->generateUrl('app_forum_show', ['id' => $post->getId()])
        ));
    }

    #[Route('/{id}/comments', name: 'app_forum_comment_create', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_USER')]
    public function createComment(
        Request $request,
        Post $post,
        ForumService $forumService,
        #[CurrentUser] ?User $viewer,
    ): RedirectResponse {
        $postId = (int) $post->getId();
        $returnTo = $this->safeReturnPath(
            (string) $request->request->get('return_to', ''),
            $this->buildCommentsAnchorUrl($postId)
        );

        if (!$viewer instanceof User) {
            $this->addFlash('error', 'Veuillez vous connecter pour commenter.');

            return $this->redirect($returnTo);
        }

        $form = $this->createForm(CommentType::class);
        $form->handleRequest($request);

        if (!$form->isSubmitted() || !$form->isValid()) {
            $this->addFlash('error', $this->firstFormError($form, 'Impossible d ajouter le commentaire.'));

            return $this->redirect($returnTo);
        }

        $data = (array) $form->getData();
        $parentCommentId = $form->get('parentCommentId')->getData();
        $result = $forumService->createComment(
            $post,
            $viewer,
            (string) ($data['content'] ?? ''),
            $parentCommentId ? (int) $parentCommentId : null
        );

        if (is_string($result)) {
            $this->addFlash('error', $result);
        } else {
            $this->addFlash('success', 'Commentaire ajoute avec succes.');
        }

        return $this->redirect($returnTo);
    }

    #[Route('/comments/{id}/delete', name: 'app_forum_comment_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_USER')]
    public function deleteComment(
        Request $request,
        Comment $comment,
        ForumService $forumService,
        #[CurrentUser] ?User $viewer,
    ): RedirectResponse {
        $postId = (int) $comment->getPost()?->getId();
        $returnTo = $this->safeReturnPath(
            (string) $request->request->get('return_to', ''),
            $this->buildCommentsAnchorUrl($postId)
        );

        $canDelete = (int) $viewer?->getId() === (int) $comment->getUser()?->getId() || $this->isGranted('ROLE_ADMIN');
        if (!$canDelete) {
            $this->addFlash('error', 'Vous ne pouvez pas supprimer ce commentaire.');
        } elseif ($this->isCsrfTokenValid('delete_forum_comment_' . $comment->getId(), (string) $request->request->get('_token'))) {
            $forumService->deleteComment($comment);
            $this->addFlash('success', 'Commentaire supprime avec succes.');
        } else {
            $this->addFlash('error', 'Jeton de securite invalide.');
        }

        return $this->redirect($returnTo);
    }

    #[Route('/comments/{id}/edit', name: 'app_forum_comment_edit', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_USER')]
    public function editComment(
        Request $request,
        Comment $comment,
        ForumService $forumService,
        #[CurrentUser] ?User $viewer,
    ): RedirectResponse {
        $postId = (int) $comment->getPost()?->getId();
        $returnTo = $this->safeReturnPath(
            (string) $request->request->get('return_to', ''),
            $this->buildCommentsAnchorUrl($postId)
        );

        $canEdit = (int) $viewer?->getId() === (int) $comment->getUser()?->getId() || $this->isGranted('ROLE_ADMIN');
        if (!$canEdit) {
            $this->addFlash('error', 'Vous ne pouvez pas modifier ce commentaire.');

            return $this->redirect($returnTo);
        }

        $form = $this->createForm(CommentType::class);
        $form->handleRequest($request);

        if (!$form->isSubmitted() || !$form->isValid()) {
            $this->addFlash('error', $this->firstFormError($form, 'Impossible de modifier le commentaire.'));

            return $this->redirect($returnTo);
        }

        $data = (array) $form->getData();
        $result = $forumService->updateComment($comment, (string) ($data['content'] ?? ''));

        if (is_string($result)) {
            $this->addFlash('error', $result);
        } else {
            $this->addFlash('success', 'Commentaire modifie avec succes.');
        }

        return $this->redirect($returnTo);
    }

    #[Route('/comments/{id}/react', name: 'app_forum_comment_react', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_USER')]
    public function reactComment(
        Request $request,
        Comment $comment,
        ReactionService $reactionService,
        #[CurrentUser] ?User $viewer,
    ): RedirectResponse {
        $postId = (int) $comment->getPost()?->getId();
        $returnTo = $this->safeReturnPath(
            (string) $request->request->get('return_to', ''),
            $this->buildCommentsAnchorUrl($postId)
        );

        if ($viewer instanceof User) {
            $result = $reactionService->toggle(
                Reaction::TARGET_COMMENT,
                (int) $comment->getId(),
                $viewer,
                (string) $request->request->get('reaction', Reaction::REACTION_LIKE)
            );

            if (is_string($result)) {
                $this->addFlash('error', $result);
            }
        }

        return $this->redirect($returnTo);
    }

    #[Route('/{id}/share', name: 'app_forum_share', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_USER')]
    public function share(
        Request $request,
        Post $post,
        ForumService $forumService,
        UserRepository $userRepository,
        #[CurrentUser] ?User $viewer,
    ): RedirectResponse {
        $returnTo = $this->safeReturnPath(
            (string) $request->request->get('return_to', ''),
            $this->generateUrl('app_forum_show', ['id' => $post->getId()])
        );

        if (!$viewer instanceof User) {
            $this->addFlash('error', 'Veuillez vous connecter pour partager cette publication.');

            return $this->redirect($returnTo);
        }

        if ($this->isGranted('ROLE_ADMIN')) {
            $this->addFlash('error', 'Les administrateurs ne peuvent pas partager de publications.');

            return $this->redirectToRoute('app_forum_index');
        }

        if (!$this->isCsrfTokenValid('share_forum_post_' . $post->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Jeton de securite invalide.');

            return $this->redirect($returnTo);
        }

        $receiverIds = $request->request->all('receiver_ids');
        $receiverIds = array_values(array_unique(array_filter(
            array_map('intval', is_array($receiverIds) ? $receiverIds : []),
            static fn (int $id): bool => $id > 0
        )));

        if ($receiverIds === []) {
            $this->addFlash('error', 'Selectionnez au moins un destinataire.');

            return $this->redirect($returnTo);
        }

        $result = $forumService->sharePost(
            $post,
            $viewer,
            $userRepository->findByIds($receiverIds),
            trim((string) $request->request->get('share_note', ''))
        );

        if (($result['sharedCount'] ?? 0) > 0) {
            $this->addFlash(
                'success',
                $result['sharedCount'] > 1
                    ? sprintf('Publication partagee avec succes a %d utilisateurs.', $result['sharedCount'])
                    : 'Publication partagee avec succes.'
            );
        }

        if (($result['errors'] ?? []) !== []) {
            $this->addFlash('error', implode(' ', array_slice($result['errors'], 0, 2)));
        } elseif (($result['sharedCount'] ?? 0) === 0) {
            $this->addFlash('error', 'Impossible de partager cette publication.');
        }

        return $this->redirect($returnTo);
    }

    private function renderIndexPage(
        Request $request,
        ForumService $forumService,
        User $viewer,
        FormInterface $postForm,
    ): Response {
        $payload = $forumService->buildFeed($viewer);

        return $this->render('forum/index.html.twig', [
            'posts' => $payload['posts'],
            'comments_by_post' => $payload['commentsByPost'],
            'share_users' => $payload['shareUsers'],
            'post_form' => $postForm,
            'current_user' => $viewer,
            'is_admin' => $this->isGranted('ROLE_ADMIN'),
            'reaction_definitions' => Reaction::getDefinitions(),
            'return_to' => $request->getRequestUri(),
        ]);
    }

    private function canManagePost(Post $post, ?User $viewer): bool
    {
        return $viewer instanceof User
            && ((int) $viewer->getId() === (int) $post->getUser()?->getId() || $this->isGranted('ROLE_ADMIN'));
    }

    private function safeReturnPath(string $candidate, string $fallback): string
    {
        $candidate = trim($candidate);
        if ($candidate === '' || !str_starts_with($candidate, '/') || preg_match('#^https?://#i', $candidate)) {
            return $fallback;
        }

        return $candidate;
    }

    private function firstFormError(FormInterface $form, string $fallback): string
    {
        foreach ($form->getErrors(true) as $error) {
            return $error->getMessage();
        }

        return $fallback;
    }

    private function buildCommentsAnchorUrl(int $postId): string
    {
        if ($postId > 0) {
            return $this->generateUrl('app_forum_show', ['id' => $postId]) . '#forum-comments-' . $postId;
        }

        return $this->generateUrl('app_forum_index');
    }
}
