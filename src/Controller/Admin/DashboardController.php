<?php

namespace App\Controller\Admin;

use App\Repository\AvisRepository;
use App\Repository\DestinationRepository;
use App\Repository\ReservationRepository;
use App\Repository\TypeDestinationRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin')]
final class DashboardController extends AbstractController
{
    #[Route('', name: 'app_admin_dashboard', methods: ['GET'])]
    public function index(
        AvisRepository $avisRepository,
        DestinationRepository $destinationRepository,
        ReservationRepository $reservationRepository,
        TypeDestinationRepository $typeDestinationRepository,
        UserRepository $userRepository
    ): Response {
        $statusRows = $reservationRepository->countByStatus();
        $statusStats = [
            'en_attente' => 0,
            'validee' => 0,
            'refusee' => 0,
        ];

        foreach ($statusRows as $row) {
            $statusStats[$row['statut']] = (int) $row['total'];
        }

        return $this->render('admin/dashboard.html.twig', [
            'stats' => [
                'destinations' => $destinationRepository->count([]),
                'reservations' => $reservationRepository->count([]),
                'types' => $typeDestinationRepository->count([]),
                'users' => $userRepository->count([]),
                'avis' => $avisRepository->count([]),
                'reservations_month' => $reservationRepository->countForCurrentMonth(),
                'avis_month' => $avisRepository->countForCurrentMonth(),
            ],
            'status_stats' => $statusStats,
            'top_destinations' => $destinationRepository->findMostReservedDestinations(),
            'top_rated' => $avisRepository->findTopRatedDestinations(),
            'upcoming_trips' => $destinationRepository->findUpcomingTrips(),
        ]);
    }
}
