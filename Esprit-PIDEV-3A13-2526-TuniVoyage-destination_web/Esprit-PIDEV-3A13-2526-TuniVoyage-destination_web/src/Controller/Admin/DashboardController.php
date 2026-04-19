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

    private const LOW_STOCK_THRESHOLD = 5;
    private const TREND_CHART_HEIGHT = 220;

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

        $monthlyReservations = $reservationRepository->countByMonth();
        $ratingDistribution = $avisRepository->countByNote();
        $totalReservations = $reservationRepository->count([]);
        $totalAvis = $avisRepository->count([]);
        $totalUsers = $userRepository->count([]);
        $lowStockProducts = $materielRepository->findLowStockProducts(self::LOW_STOCK_THRESHOLD);
        $validationRate = $totalReservations > 0 ? (int) round(($statusStats['validee'] / $totalReservations) * 100) : 0;
        $reviewRate = $totalReservations > 0 ? (int) round(($totalAvis / $totalReservations) * 100) : 0;
        $statusBreakdown = $this->buildStatusBreakdown($statusStats, $totalReservations);
        $monthlySeries = $this->buildMonthlySeries($monthlyReservations);
        $ratingSeries = $this->buildRatingSeries($ratingDistribution);
        $overviewCards = [
            ['label' => 'Destinations', 'value' => $destinationRepository->count([]), 'tone' => 'forest'],
            ['label' => 'Reservations', 'value' => $totalReservations, 'tone' => 'sky'],
            ['label' => 'Avis', 'value' => $totalAvis, 'tone' => 'amber'],
            ['label' => 'Utilisateurs', 'value' => $totalUsers, 'tone' => 'violet'],
        ];

        return $this->render('admin/dashboard.html.twig', [
            'stats' => [
                'destinations' => $destinationRepository->count([]),
                'reservations' => $totalReservations,
                'types' => $typeDestinationRepository->count([]),
                'users' => $totalUsers,
                'avis' => $totalAvis,
                'reservations_month' => $reservationRepository->countForCurrentMonth(),
                'avis_month' => $avisRepository->countForCurrentMonth(),
                'products' => $materielRepository->count([]),
                'shop_orders' => $commandeRepository->count([]),
                'reclamations' => $reclamationRepository->count([]),
            ],
            'validation_rate' => $validationRate,
            'review_rate' => $reviewRate,
            'status_stats' => $statusStats,
            'status_breakdown' => $statusBreakdown,
            'monthly_series' => $monthlySeries,
            'rating_series' => $ratingSeries,
            'trend_points' => $this->buildTrendPoints($monthlySeries),
            'overview_cards' => $overviewCards,
            'top_destinations' => $destinationRepository->findMostReservedDestinations(),
            'top_rated' => $avisRepository->findTopRatedDestinations(),
            'upcoming_trips' => $destinationRepository->findUpcomingTrips(),
            'low_stock_products' => $lowStockProducts,
            'low_stock_threshold' => self::LOW_STOCK_THRESHOLD,
        ]);
    }

    /**
     * @param array<string, int> $statusStats
     *
     * @return array<int, array{label: string, total: int, percent: int, tone: string}>
     */
    private function buildStatusBreakdown(array $statusStats, int $totalReservations): array
    {
        $map = [
            'en_attente' => ['En attente', 'pending'],
            'validee' => ['Validees', 'confirmed'],
            'refusee' => ['Refusees', 'danger'],
        ];

        $rows = [];
        foreach ($map as $key => [$label, $tone]) {
            $total = $statusStats[$key] ?? 0;
            $rows[] = [
                'label' => $label,
                'total' => $total,
                'percent' => $totalReservations > 0 ? (int) round(($total / $totalReservations) * 100) : 0,
                'tone' => $tone,
            ];
        }

        return $rows;
    }

    /**
     * @param array<int, array{label: string, total: int}> $rows
     *
     * @return array<int, array{label: string, total: int, height: int}>
     */
    private function buildMonthlySeries(array $rows): array
    {
        $max = max(1, ...array_map(static fn (array $row): int => (int) $row['total'], $rows));

        return array_map(static function (array $row) use ($max): array {
            $total = (int) $row['total'];

            return [
                'label' => (string) $row['label'],
                'total' => $total,
                'height' => max(16, (int) round(($total / $max) * 100)),
            ];
        }, $rows);
    }

    /**
     * @param array<int, array{note: int, total: int}> $rows
     *
     * @return array<int, array{label: string, total: int, percent: int}>
     */
    private function buildRatingSeries(array $rows): array
    {
        $max = max(1, ...array_map(static fn (array $row): int => (int) $row['total'], $rows));

        return array_map(static function (array $row) use ($max): array {
            $total = (int) $row['total'];

            return [
                'label' => $row['note'].'/5',
                'total' => $total,
                'percent' => max(10, (int) round(($total / $max) * 100)),
            ];
        }, $rows);
    }

    /**
     * @param array<int, array{label: string, total: int, height: int}> $series
     */
    private function buildTrendPoints(array $series): string
    {
        if ([] === $series) {
            return '';
        }

        $width = 620;
        $height = self::TREND_CHART_HEIGHT;
        $count = count($series);
        $stepX = $count > 1 ? $width / ($count - 1) : $width;

        $points = [];
        foreach ($series as $index => $row) {
            $x = (int) round($index * $stepX);
            $y = (int) round($height - (($row['height'] / 100) * ($height - 24)) - 12);
            $points[] = $x.','.$y;
        }

        return implode(' ', $points);
    }
}
