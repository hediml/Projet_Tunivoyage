<?php

namespace App\Controller\Api;

use App\Repository\Boutique\CommandeRepository;
use App\Repository\Forum\PostRepository;
use App\Repository\Messages\MessageRepository;
use App\Repository\Reclamation\ReclamationRepository;
use App\Repository\ReservationRepository;
use App\Security\SessionAuth;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Lightweight API endpoints for AJAX live-polling.
 * Returns JSON data that the front-end JS uses to refresh page sections in real time.
 */
#[Route('/api/live')]
final class LiveUpdateController extends AbstractController
{
    #[Route('/counts', name: 'api_live_counts', methods: ['GET'])]
    public function counts(
        Request $request,
        SessionAuth $legacyAuth,
        PostRepository $postRepository,
        ReclamationRepository $reclamationRepository,
        CommandeRepository $commandeRepository,
        ReservationRepository $reservationRepository,
        MessageRepository $messageRepository,
    ): JsonResponse {
        if (!$legacyAuth->isAuthenticated()) {
            return $this->json(['error' => 'Unauthorized'], Response::HTTP_UNAUTHORIZED);
        }

        $isAdmin = $legacyAuth->isAdmin();
        $userId = $legacyAuth->getUserId();

        $data = [
            'timestamp' => (new \DateTimeImmutable())->format('c'),
            'posts_count' => $postRepository->countAll(),
            'posts_latest_id' => $postRepository->findLatestId(),
        ];

        if ($isAdmin) {
            $data['reclamations_pending'] = $reclamationRepository->countByStatusValue('non_lu');
            $data['commandes_pending'] = $commandeRepository->countByStatus('en_attente');
            $data['reservations_pending'] = $reservationRepository->countByStatusValue('en_attente');
        } else {
            $data['my_reclamations_count'] = $reclamationRepository->countForUser($userId);
            $data['my_reservations_count'] = $reservationRepository->countForUser($userId);
            $data['my_commandes_count'] = $commandeRepository->countForUser($userId);
            $data['my_unread_messages'] = $messageRepository->countUnreadForUser($userId);
        }

        return $this->json($data);
    }

    #[Route('/feed/{module}', name: 'api_live_feed', methods: ['GET'])]
    public function feed(
        string $module,
        Request $request,
        SessionAuth $legacyAuth,
        PostRepository $postRepository,
        ReclamationRepository $reclamationRepository,
        CommandeRepository $commandeRepository,
        ReservationRepository $reservationRepository,
    ): Response {
        if (!$legacyAuth->isAuthenticated()) {
            return $this->json(['error' => 'Unauthorized'], Response::HTTP_UNAUTHORIZED);
        }

        $isAdmin = $legacyAuth->isAdmin();
        $userId = $legacyAuth->getUserId();

        return match ($module) {
            'forum' => $this->renderForumFeed($postRepository),
            'reclamations' => $isAdmin
                ? $this->renderAdminReclamationsFeed($request, $reclamationRepository)
                : $this->renderClientReclamationsFeed($userId, $reclamationRepository),
            'commandes' => $isAdmin
                ? $this->renderAdminCommandesFeed($commandeRepository)
                : $this->renderClientCommandesFeed($userId, $commandeRepository),
            'reservations' => $isAdmin
                ? $this->renderAdminReservationsFeed($reservationRepository)
                : $this->renderClientReservationsFeed($userId, $reservationRepository),
            default => $this->json(['error' => 'Module inconnu'], Response::HTTP_NOT_FOUND),
        };
    }

    private function renderForumFeed(PostRepository $postRepository): Response
    {
        return $this->render('forum/_feed_ajax.html.twig', [
            'posts' => $postRepository->findLatestPosts(20),
        ]);
    }

    private function renderAdminReclamationsFeed(Request $request, ReclamationRepository $reclamationRepository): Response
    {
        $status = trim((string) $request->query->get('status', ''));
        $type = trim((string) $request->query->get('type', ''));

        return $this->render('reclamation/admin/_list_ajax.html.twig', [
            'reclamations' => $reclamationRepository->findForAdmin($status ?: null, $type ?: null),
        ]);
    }

    private function renderClientReclamationsFeed(int $userId, ReclamationRepository $reclamationRepository): Response
    {
        return $this->render('reclamation/client/_list_ajax.html.twig', [
            'reclamations' => $reclamationRepository->findForUserById($userId),
        ]);
    }

    private function renderAdminCommandesFeed(CommandeRepository $commandeRepository): Response
    {
        return $this->render('boutique/admin/_commandes_ajax.html.twig', [
            'commandes' => $commandeRepository->findAllOrdered(),
        ]);
    }

    private function renderClientCommandesFeed(int $userId, CommandeRepository $commandeRepository): Response
    {
        return $this->render('boutique/client/_history_ajax.html.twig', [
            'orders' => $commandeRepository->findForUserById($userId),
        ]);
    }

    private function renderAdminReservationsFeed(ReservationRepository $reservationRepository): Response
    {
        return $this->render('reservation/admin/_list_ajax.html.twig', [
            'reservations' => $reservationRepository->findAllOrdered(),
        ]);
    }

    private function renderClientReservationsFeed(int $userId, ReservationRepository $reservationRepository): Response
    {
        return $this->render('reservation/client/_list_ajax.html.twig', [
            'reservations' => $reservationRepository->findForUserById($userId),
        ]);
    }
}
