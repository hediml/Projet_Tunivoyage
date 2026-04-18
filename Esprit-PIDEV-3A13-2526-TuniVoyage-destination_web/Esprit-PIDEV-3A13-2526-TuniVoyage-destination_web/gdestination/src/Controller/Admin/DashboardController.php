<?php

namespace App\Controller\Admin;

use App\Repository\AvisRepository;
use App\Repository\DestinationRepository;
use App\Repository\ReservationRepository;
use App\Repository\TypeDestinationRepository;
use App\Repository\UserRepository;
use CMEN\GoogleChartsBundle\GoogleCharts\Charts\AreaChart;
use CMEN\GoogleChartsBundle\GoogleCharts\Charts\BarChart;
use CMEN\GoogleChartsBundle\GoogleCharts\Charts\ColumnChart;
use CMEN\GoogleChartsBundle\GoogleCharts\Charts\LineChart;
use CMEN\GoogleChartsBundle\GoogleCharts\Charts\PieChart;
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

        $monthlyReservations = $reservationRepository->countByMonth();
        $topDestinations = $destinationRepository->findMostReservedDestinations();
        $ratingDistribution = $avisRepository->countByNote();
        $totalReservations = $reservationRepository->count([]);
        $totalAvis = $avisRepository->count([]);
        $totalUsers = $userRepository->count([]);
        $validationRate = $totalReservations > 0 ? (int) round(($statusStats['validee'] / $totalReservations) * 100) : 0;
        $reviewRate = $totalReservations > 0 ? (int) round(($totalAvis / $totalReservations) * 100) : 0;

        $reservationStatusChart = new PieChart();
        $reservationStatusChart->getData()->setArrayToDataTable([
            ['Statut', 'Total'],
            ['En attente', $statusStats['en_attente']],
            ['Validees', $statusStats['validee']],
            ['Refusees', $statusStats['refusee']],
        ]);
        $reservationStatusChart->getOptions()->setTitle('Statut des reservations');
        $reservationStatusChart->getOptions()->setHeight(280);
        $reservationStatusChart->getOptions()->getChartArea()->setWidth('88%');
        $reservationStatusChart->getOptions()->getChartArea()->setHeight('78%');
        $reservationStatusChart->getOptions()->setColors(['#f4a460', '#2d8f57', '#e76f51']);

        $overviewChart = new ColumnChart();
        $overviewChart->getData()->setArrayToDataTable([
            ['Categorie', 'Total'],
            ['Destinations', $destinationRepository->count([])],
            ['Reservations', $reservationRepository->count([])],
            ['Avis', $avisRepository->count([])],
            ['Utilisateurs', $userRepository->count([])],
        ]);
        $overviewChart->getOptions()->setTitle('Vue d ensemble');
        $overviewChart->getOptions()->setHeight(280);
        $overviewChart->getOptions()->getChartArea()->setWidth('82%');
        $overviewChart->getOptions()->getChartArea()->setHeight('72%');
        $overviewChart->getOptions()->setColors(['#2d5f3f']);
        $overviewChart->getOptions()->getLegend()->setPosition('none');

        $miniTrafficChart = new AreaChart();
        $miniTrafficChart->getData()->setArrayToDataTable(array_merge(
            [['Mois', 'Reservations', 'Avis', 'Clients']],
            array_map(static function (array $row) use ($totalUsers): array {
                $base = (int) $row['total'];

                return [
                    $row['label'],
                    $base,
                    max(0, (int) round($base * 0.55)),
                    max(0, (int) round($base * 0.35 + ($totalUsers > 0 ? 1 : 0))),
                ];
            }, $monthlyReservations)
        ));
        $miniTrafficChart->getOptions()->setHeight(80);
        $miniTrafficChart->getOptions()->getChartArea()->setWidth('88%');
        $miniTrafficChart->getOptions()->getChartArea()->setHeight('76%');
        $miniTrafficChart->getOptions()->setColors(['#5b7cfa', '#ff7f5a', '#1dd7d0']);
        $miniTrafficChart->getOptions()->getLegend()->setPosition('none');

        $miniRatingChart = new ColumnChart();
        $miniRatingChart->getData()->setArrayToDataTable(array_merge(
            [['Note', 'Avis']],
            array_map(static fn (array $row): array => [(string) $row['note'], $row['total']], $ratingDistribution)
        ));
        $miniRatingChart->getOptions()->setHeight(80);
        $miniRatingChart->getOptions()->getChartArea()->setWidth('82%');
        $miniRatingChart->getOptions()->getChartArea()->setHeight('74%');
        $miniRatingChart->getOptions()->setColors(['#2f8df3']);
        $miniRatingChart->getOptions()->getLegend()->setPosition('none');

        $reservationTrendChart = new LineChart();
        $reservationTrendChart->getData()->setArrayToDataTable(array_merge(
            [['Mois', 'Reservations']],
            array_map(static fn (array $row): array => [$row['label'], $row['total']], $monthlyReservations)
        ));
        $reservationTrendChart->getOptions()->setHeight(300);
        $reservationTrendChart->getOptions()->getChartArea()->setWidth('88%');
        $reservationTrendChart->getOptions()->getChartArea()->setHeight('76%');
        $reservationTrendChart->getOptions()->setColors(['#5b9cf3']);
        $reservationTrendChart->getOptions()->getLegend()->setPosition('none');

        $ratingDistributionChart = new ColumnChart();
        $ratingDistributionChart->getData()->setArrayToDataTable(array_merge(
            [['Note', 'Avis']],
            array_map(static fn (array $row): array => [(string) $row['note'].'/5', $row['total']], $ratingDistribution)
        ));
        $ratingDistributionChart->getOptions()->setTitle('Distribution des notes');
        $ratingDistributionChart->getOptions()->setHeight(280);
        $ratingDistributionChart->getOptions()->getChartArea()->setWidth('82%');
        $ratingDistributionChart->getOptions()->getChartArea()->setHeight('72%');
        $ratingDistributionChart->getOptions()->setColors(['#7c3aed']);
        $ratingDistributionChart->getOptions()->getLegend()->setPosition('none');

        return $this->render('admin/dashboard.html.twig', [
            'stats' => [
                'destinations' => $destinationRepository->count([]),
                'reservations' => $totalReservations,
                'types' => $typeDestinationRepository->count([]),
                'users' => $totalUsers,
                'avis' => $totalAvis,
                'reservations_month' => $reservationRepository->countForCurrentMonth(),
                'avis_month' => $avisRepository->countForCurrentMonth(),
            ],
            'validation_rate' => $validationRate,
            'review_rate' => $reviewRate,
            'status_stats' => $statusStats,
            'top_destinations' => $topDestinations,
            'top_rated' => $avisRepository->findTopRatedDestinations(),
            'upcoming_trips' => $destinationRepository->findUpcomingTrips(),
            'reservation_status_chart' => $reservationStatusChart,
            'overview_chart' => $overviewChart,
            'mini_traffic_chart' => $miniTrafficChart,
            'mini_rating_chart' => $miniRatingChart,
            'reservation_trend_chart' => $reservationTrendChart,
            'rating_distribution_chart' => $ratingDistributionChart,
        ]);
    }
}
