<?php

namespace App\Controller\Admin;

use App\Entity\Forum\Comment;
use App\Entity\Forum\Post;
use App\Entity\Utilisateur\User;
use App\Repository\Utilisateur\UserRepository;
use App\Service\Forum\ForumService;
use App\Service\Messages\MessagingService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin')]
#[IsGranted('ROLE_ADMIN')]
final class ModerationController extends AbstractController
{
    #[Route('/forum/posts', name: 'app_admin_forum_posts', methods: ['GET'])]
    public function forumPosts(ForumService $forumService): Response
    {
        return $this->render('admin/forum_posts.html.twig', [
            'posts' => $forumService->buildAdminPosts(),
        ]);
    }

    #[Route('/forum/posts/{id}/delete', name: 'app_admin_forum_post_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function deleteForumPost(Request $request, Post $post, ForumService $forumService): RedirectResponse
    {
        if ($this->isCsrfTokenValid('admin_delete_forum_post_' . $post->getId(), (string) $request->request->get('_token'))) {
            $forumService->deletePost($post);
            $this->addFlash('success', 'Post supprime avec succes.');
        } else {
            $this->addFlash('error', 'Jeton CSRF invalide.');
        }

        return $this->redirectToRoute('app_admin_forum_posts');
    }

    #[Route('/forum/comments', name: 'app_admin_forum_comments', methods: ['GET'])]
    public function forumComments(ForumService $forumService): Response
    {
        return $this->render('admin/forum_comments.html.twig', [
            'comments' => $forumService->buildAdminComments(),
        ]);
    }

    #[Route('/forum/comments/{id}/delete', name: 'app_admin_forum_comment_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function deleteForumComment(Request $request, Comment $comment, ForumService $forumService): RedirectResponse
    {
        if ($this->isCsrfTokenValid('admin_delete_forum_comment_' . $comment->getId(), (string) $request->request->get('_token'))) {
            $forumService->deleteComment($comment);
            $this->addFlash('success', 'Commentaire et ses reponses supprimes avec succes.');
        } else {
            $this->addFlash('error', 'Jeton CSRF invalide.');
        }

        return $this->redirectToRoute('app_admin_forum_comments');
    }

    #[Route('/messages', name: 'app_admin_messages', methods: ['GET'])]
    public function messages(MessagingService $messagingService): Response
    {
        return $this->render('admin/messages_index.html.twig', [
            'conversations' => $messagingService->buildAdminConversations(),
        ]);
    }

    #[Route('/messages/{userA}/{userB}', name: 'app_admin_messages_show', methods: ['GET'], requirements: ['userA' => '\d+', 'userB' => '\d+'])]
    public function showConversation(
        int $userA,
        int $userB,
        UserRepository $userRepository,
        MessagingService $messagingService
    ): Response {
        if ($userA <= 0 || $userB <= 0 || $userA === $userB) {
            throw $this->createNotFoundException('Conversation invalide.');
        }

        $firstUser = $userRepository->find($userA);
        $secondUser = $userRepository->find($userB);

        if (!$firstUser instanceof User || !$secondUser instanceof User) {
            throw $this->createNotFoundException('Conversation introuvable.');
        }

        return $this->render('admin/messages_show.html.twig', [
            'user_a' => $firstUser,
            'user_b' => $secondUser,
            'messages' => $messagingService->buildAdminConversationRows($userA, $userB),
        ]);
    }

    #[Route('/users', name: 'app_admin_users_index', methods: ['GET'])]
    public function users(UserRepository $userRepository): Response
    {
        return $this->render('admin/user/index.html.twig', [
            'users' => $userRepository->findBy([], ['createdAt' => 'DESC']),
        ]);
    }

    #[Route('/users/{id}/delete', name: 'app_admin_user_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function deleteUser(Request $request, User $user, UserRepository $userRepository, EntityManagerInterface $entityManager): RedirectResponse
    {
        if ($this->getUser() === $user) {
            $this->addFlash('error', 'Vous ne pouvez pas vous supprimer vous-meme.');

            return $this->redirectToRoute('app_admin_users_index');
        }

        if ($this->isCsrfTokenValid('admin_delete_user_' . $user->getId(), (string) $request->request->get('_token'))) {
            $entityManager->remove($user);
            $entityManager->flush();

            $this->addFlash('success', 'Utilisateur supprime avec succes.');
        } else {
            $this->addFlash('error', 'Jeton CSRF invalide.');
        }

        return $this->redirectToRoute('app_admin_users_index');
    }
}

