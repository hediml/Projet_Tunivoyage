<?php

namespace App\Controller;

<<<<<<< HEAD
use App\Repository\Messages\MessageRepository;
use App\Repository\ReservationRepository;
=======
>>>>>>> origin/HEDI_WEB1
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET'])]
<<<<<<< HEAD
    public function index(ReservationRepository $reservationRepository, MessageRepository $messageRepository): Response
    {
        if ($this->isGranted('ROLE_ADMIN')) {
            return $this->redirectToRoute('app_admin_dashboard');
        }

        $user = $this->getUser();
        if ($user instanceof \App\Entity\Utilisateur\User) {
            // Stats for the dashboard
            $reservationsCount = count($reservationRepository->findByUserId((int) $user->getId()));

            // Total messages involving the user
            $messagesStats = $messageRepository->count([
                'sender' => $user,
            ]) + $messageRepository->count([
                            'receiver' => $user,
                        ]);

            return $this->render('client/dashboard.html.twig', [
                'stats' => [
                    'reservations' => $reservationsCount,
                    'messages' => $messagesStats,
                ],
            ]);
        }

=======
    public function index(): Response
    {
>>>>>>> origin/HEDI_WEB1
        return $this->redirectToRoute('app_forum_index');
    }
}

