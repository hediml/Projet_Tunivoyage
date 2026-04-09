<?php

namespace App\Controller\Messages;

use App\Entity\Forum\Reaction;
use App\Entity\Messages\Message;
use App\Entity\User;
use App\Form\Messages\MessageType;
use App\Repository\Messages\MessageRepository;
use App\Repository\UserRepository;
use App\Service\Messages\MessagingService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/messages')]
final class MessageController extends AbstractController
{
    #[Route('/', name: 'app_messages_index', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function index(
        MessagingService $messagingService,
        UserRepository $userRepository,
        #[CurrentUser] ?User $viewer,
    ): Response {
        if (!$viewer instanceof User) {
            return $this->redirectToRoute('app_login');
        }

        return $this->render('messages/index.html.twig', [
            'conversations' => $messagingService->buildConversationList($viewer),
            'available_users' => $userRepository->findAllExcept((int) $viewer->getId()),
            'current_user' => $viewer,
        ]);
    }

    #[Route('/chat/{id}', name: 'app_messages_chat', methods: ['GET'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_USER')]
    public function chat(
        int $id,
        MessagingService $messagingService,
        UserRepository $userRepository,
        #[CurrentUser] ?User $viewer,
    ): Response {
        if (!$viewer instanceof User) {
            return $this->redirectToRoute('app_login');
        }

        $otherUser = $userRepository->find($id);

        if (!$otherUser instanceof User || (int) $otherUser->getId() === (int) $viewer->getId()) {
            $this->addFlash('error', 'Destinataire invalide.');

            return $this->redirectToRoute('app_messages_index');
        }

        return $this->render('messages/chat.html.twig', [
            'messages' => $messagingService->buildChat($viewer, $otherUser),
            'other_user' => $otherUser,
            'current_user' => $viewer,
            'conversations' => $messagingService->buildConversationList($viewer),
            'available_users' => $userRepository->findAllExcept((int) $viewer->getId()),
            'message_form' => $this->createForm(MessageType::class),
            'reaction_definitions' => Reaction::getDefinitions(),
        ]);
    }

    #[Route('/chat/{id}/send', name: 'app_messages_send_ajax', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_USER')]
    public function sendAjax(
        Request $request,
        int $id,
        MessagingService $messagingService,
        UserRepository $userRepository,
        #[CurrentUser] ?User $viewer,
    ): Response {
        $otherUser = $userRepository->find($id);
        if (!$viewer instanceof User || !$otherUser instanceof User) {
            return $this->json(['success' => false, 'error' => 'Destinataire invalide.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $form = $this->createForm(MessageType::class);
        $form->handleRequest($request);

        if (!$form->isSubmitted() || !$form->isValid()) {
            return $this->json([
                'success' => false,
                'error' => $this->firstFormError($form, 'Impossible d envoyer le message.'),
                'form_errors' => $this->allFormErrors($form),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $data = (array) $form->getData();
        try {
            $result = $messagingService->sendMessage(
                $viewer,
                $otherUser,
                (string) ($data['content'] ?? ''),
                $form->get('attachment')->getData()
            );
        } catch (\Throwable $e) {
            return $this->json([
                'success' => false,
                'error' => 'Upload impossible: '.$e->getMessage(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if (!$result instanceof Message) {
            return $this->json(['success' => false, 'error' => $result], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if (!$request->isXmlHttpRequest()) {
            return $this->redirectToRoute('app_messages_chat', ['id' => (int) $otherUser->getId()]);
        }

        $payloads = $messagingService->syncConversation($viewer, $otherUser, max(0, (int) $result->getId() - 1));

        return $this->json([
            'success' => true,
            'messages' => $payloads,
        ]);
    }

    #[Route('/chat/{id}/sync', name: 'app_messages_sync', methods: ['GET'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_USER')]
    public function sync(
        Request $request,
        int $id,
        MessagingService $messagingService,
        UserRepository $userRepository,
        #[CurrentUser] ?User $viewer,
    ): JsonResponse {
        $otherUser = $userRepository->find($id);
        if (!$viewer instanceof User || !$otherUser instanceof User) {
            return $this->json([], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return $this->json(
            $messagingService->syncConversation($viewer, $otherUser, max(0, $request->query->getInt('last_id', 0)))
        );
    }

    #[Route('/{id}/react', name: 'app_messages_react_ajax', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_USER')]
    public function react(
        Request $request,
        int $id,
        MessageRepository $messageRepository,
        MessagingService $messagingService,
        #[CurrentUser] ?User $viewer,
    ): Response {
        if (!$viewer instanceof User) {
            return $this->json(['success' => false, 'error' => 'Utilisateur introuvable.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $message = $messageRepository->find($id);
        if (!$message instanceof Message) {
            return $this->json(['success' => false, 'error' => 'Message introuvable.'], Response::HTTP_NOT_FOUND);
        }

        // Only allow reacting to messages in viewer's conversations
        $senderId = (int) ($message->getSender()?->getId() ?? 0);
        $receiverId = (int) ($message->getReceiver()?->getId() ?? 0);
        $viewerId = (int) ($viewer->getId() ?? 0);
        if ($viewerId <= 0 || ($viewerId !== $senderId && $viewerId !== $receiverId)) {
            return $this->json(['success' => false, 'error' => 'Action interdite.'], Response::HTTP_FORBIDDEN);
        }

        $result = $messagingService->reactToMessage(
            $message,
            $viewer,
            (string) $request->request->get('reaction', Reaction::REACTION_LIKE)
        );

        if (is_string($result)) {
            return $this->json(['success' => false, 'error' => $result], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if (!$request->isXmlHttpRequest()) {
            $otherUserId = $viewerId === $senderId ? $receiverId : $senderId;
            if ($otherUserId > 0) {
                return $this->redirectToRoute('app_messages_chat', ['id' => $otherUserId]);
            }

            return $this->redirectToRoute('app_messages_index');
        }

        return $this->json([
            'success' => true,
            'stats' => $result,
        ]);
    }

    #[Route('/{id}/delete', name: 'app_messages_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function deleteMessage(
        Request $request,
        Message $message,
        MessagingService $messagingService,
        #[CurrentUser] ?User $viewer,
    ): RedirectResponse {
        if (!$viewer instanceof User) {
            return $this->redirectToRoute('app_login');
        }

        $senderId = (int) ($message->getSender()?->getId() ?? 0);
        $receiverId = (int) ($message->getReceiver()?->getId() ?? 0);
        $viewerId = (int) $viewer->getId();

        if ($viewerId !== $senderId && $viewerId !== $receiverId) {
            $this->addFlash('error', 'Action interdite.');
            return $this->redirectToRoute('app_messages_index');
        }

        if ($this->isCsrfTokenValid('delete_message_'.$message->getId(), (string) $request->request->get('_token'))) {
            $messagingService->deleteMessage($message);
            $this->addFlash('success', 'Message supprime avec succes.');
        }

        $otherUserId = $viewerId === $senderId ? $receiverId : $senderId;
        if ($otherUserId > 0) {
            return $this->redirectToRoute('app_messages_chat', ['id' => $otherUserId]);
        }

        return $this->redirectToRoute('app_messages_index');
    }

    private function firstFormError(FormInterface $form, string $fallback): string
    {
        foreach ($form->getErrors(true) as $error) {
            return $error->getMessage();
        }

        return $fallback;
    }

    /**
     * @return string[]
     */
    private function allFormErrors(FormInterface $form): array
    {
        $errors = [];
        foreach ($form->getErrors(true) as $error) {
            $message = trim((string) $error->getMessage());
            if ($message !== '') {
                $errors[] = $message;
            }
        }

        return array_values(array_unique($errors));
    }
}
