<?php

namespace App\Controller\Admin;

use App\Controller\Shared\LegacySessionControllerTrait;
use App\Repository\Boutique\CommandeRepository;
use App\Repository\Boutique\MaterielRepository;
use App\Repository\Reclamation\ReclamationRepository;
use App\Repository\AvisRepository;
use App\Repository\DestinationRepository;
use App\Repository\ReservationRepository;
use App\Repository\TypeDestinationRepository;
use App\Repository\UserRepository;
use App\Security\LegacySessionAuth;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin')]
final class DashboardController extends AbstractController
{
    use LegacySessionControllerTrait;

    #[Route('', name: 'app_admin_dashboard', methods: ['GET'])]
    public function index(
        Request $request,
        AvisRepository $avisRepository,
        DestinationRepository $destinationRepository,
        ReservationRepository $reservationRepository,
        TypeDestinationRepository $typeDestinationRepository,
        UserRepository $userRepository,
        MaterielRepository $materielRepository,
        CommandeRepository $commandeRepository,
        ReclamationRepository $reclamationRepository,
        LegacySessionAuth $legacyAuth,
    ): Response {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
            return $response;
        }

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
                'products' => $materielRepository->count([]),
                'shop_orders' => $commandeRepository->count([]),
                'reclamations' => $reclamationRepository->count([]),
            ],
            'status_stats' => $statusStats,
            'top_destinations' => $destinationRepository->findMostReservedDestinations(),
            'top_rated' => $avisRepository->findTopRatedDestinations(),
            'upcoming_trips' => $destinationRepository->findUpcomingTrips(),
        ]);
    }
}
