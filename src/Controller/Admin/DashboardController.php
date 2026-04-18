<?php

namespace App\Controller\Admin;

<<<<<<< HEAD
=======
use App\Controller\Shared\LegacySessionControllerTrait;
use App\Repository\Boutique\CommandeRepository;
use App\Repository\Boutique\MaterielRepository;
use App\Repository\Reclamation\ReclamationRepository;
>>>>>>> origin/HEDI_WEB1
use App\Repository\AvisRepository;
use App\Repository\DestinationRepository;
use App\Repository\ReservationRepository;
use App\Repository\TypeDestinationRepository;
use App\Repository\UserRepository;
<<<<<<< HEAD
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
=======
use App\Security\LegacySessionAuth;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
>>>>>>> origin/HEDI_WEB1
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin')]
final class DashboardController extends AbstractController
{
<<<<<<< HEAD
    #[Route('', name: 'app_admin_dashboard', methods: ['GET'])]
    public function index(
=======
    use LegacySessionControllerTrait;

    #[Route('', name: 'app_admin_dashboard', methods: ['GET'])]
    public function index(
        Request $request,
>>>>>>> origin/HEDI_WEB1
        AvisRepository $avisRepository,
        DestinationRepository $destinationRepository,
        ReservationRepository $reservationRepository,
        TypeDestinationRepository $typeDestinationRepository,
<<<<<<< HEAD
        UserRepository $userRepository
    ): Response {
=======
        UserRepository $userRepository,
        MaterielRepository $materielRepository,
        CommandeRepository $commandeRepository,
        ReclamationRepository $reclamationRepository,
        LegacySessionAuth $legacyAuth,
    ): Response {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
            return $response;
        }

>>>>>>> origin/HEDI_WEB1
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
<<<<<<< HEAD
=======
                'products' => $materielRepository->count([]),
                'shop_orders' => $commandeRepository->count([]),
                'reclamations' => $reclamationRepository->count([]),
>>>>>>> origin/HEDI_WEB1
            ],
            'status_stats' => $statusStats,
            'top_destinations' => $destinationRepository->findMostReservedDestinations(),
            'top_rated' => $avisRepository->findTopRatedDestinations(),
            'upcoming_trips' => $destinationRepository->findUpcomingTrips(),
        ]);
    }
}
