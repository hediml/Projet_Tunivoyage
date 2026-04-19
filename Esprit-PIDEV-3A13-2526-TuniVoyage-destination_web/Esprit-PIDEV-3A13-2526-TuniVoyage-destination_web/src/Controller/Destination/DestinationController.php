<?php

namespace App\Controller\Destination;

use App\Entity\Destination;
use App\Controller\Shared\LegacySessionControllerTrait;
use App\Form\DestinationType;
use App\Repository\AvisRepository;
use App\Repository\DestinationRepository;
use App\Repository\ReservationRepository;
use App\Repository\TypeDestinationRepository;
use App\Security\LegacySessionAuth;
use Doctrine\ORM\EntityManagerInterface;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\String\Slugger\SluggerInterface;
use Symfony\UX\Chartjs\Builder\ChartBuilderInterface;
use Symfony\UX\Chartjs\Model\Chart;

#[Route('/admin/destination')]
final class DestinationController extends AbstractController
{
    use LegacySessionControllerTrait;

    private const CHART_HEIGHT = 220;

    #[Route('', name: 'app_destination_index', methods: ['GET'])]
    public function index(
        Request $request,
        DestinationRepository $destinationRepository,
        TypeDestinationRepository $typeDestinationRepository,
        LegacySessionAuth $legacyAuth,
        PaginatorInterface $paginator,
    ): Response
    {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
            return $response;
        }

        $search = trim((string) $request->query->get('search', ''));
        $region = trim((string) $request->query->get('region', ''));
        $difficulte = trim((string) $request->query->get('difficulte', ''));
        $rawTypeId = $request->query->get('type', '');
        $typeId = is_scalar($rawTypeId) && ctype_digit((string) $rawTypeId) ? (int) $rawTypeId : 0;
        $ville = trim((string) $request->query->get('ville', ''));
        $statut = trim((string) $request->query->get('statut', ''));
        $dateFrom = trim((string) $request->query->get('date_from', ''));
        $dateTo = trim((string) $request->query->get('date_to', ''));
        $noteMin = $request->query->get('note_min');
        $destinations = $destinationRepository->findByFilters(
            $search ?: null,
            $region ?: null,
            $difficulte ?: null,
            $typeId > 0 ? $typeId : null,
            $ville ?: null,
            $statut ?: null,
            $dateFrom ?: null,
            $dateTo ?: null,
            '' !== (string) $noteMin ? (float) $noteMin : null
        );
        $pagination = $paginator->paginate(
            $destinations,
            max(1, $request->query->getInt('page', 1)),
            8
        );

        if ($request->isXmlHttpRequest()) {
            return $this->render('destination/admin/_results.html.twig', [
                'destinations' => $pagination,
            ]);
        }

        return $this->render('destination/admin/index.html.twig', [
            'destinations' => $pagination,
            'filters' => [
                'search' => $search,
                'region' => $region,
                'difficulte' => $difficulte,
                'type' => $typeId,
                'ville' => $ville,
                'statut' => $statut,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'note_min' => (string) $noteMin,
            ],
            'regions' => $destinationRepository->findDistinctRegions(),
            'difficultes' => $destinationRepository->findDistinctDifficultes(),
            'statuts' => $destinationRepository->findDistinctStatuts(),
            'types' => $typeDestinationRepository->findBy([], ['nom' => 'ASC']),
        ]);
    }

    #[Route('/statistiques', name: 'app_destination_statistics', methods: ['GET'])]
    public function statistics(
        Request $request,
        DestinationRepository $destinationRepository,
        AvisRepository $avisRepository,
        ReservationRepository $reservationRepository,
        LegacySessionAuth $legacyAuth,
    ): Response {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
            return $response;
        }

        $totalDestinations = $destinationRepository->count([]);
        $archivedDestinations = $destinationRepository->countArchived();
        $activeDestinations = max(0, $totalDestinations - $archivedDestinations);
        $totalRatings = $avisRepository->count([]);
        $averageRating = $avisRepository->getGlobalAverageNote();
        $ratingUsers = $avisRepository->countDistinctUsers();
        $favoriteLinks = $destinationRepository->countFavoritesTotal();
        $favoriteUsers = $destinationRepository->countDistinctFavoritingUsers();
        $favoritedDestinations = $destinationRepository->countDistinctFavoritedDestinations();
        $monthlyReservations = $reservationRepository->countByMonth();
        $monthlyReviews = $avisRepository->countByMonth();

        $statusSeries = $this->buildBreakdownSeries($destinationRepository->countByStatus(), 'statut');
        $regionSeries = $this->buildMetricSeries($destinationRepository->countByRegion());
        $typeSeries = $this->buildMetricSeries($destinationRepository->countByType());
        $reviewSeries = $this->buildMetricSeries($avisRepository->countByNote(), 'note', static fn (string $label): string => $label.'/5');
        $favoritesSeries = $this->buildMetricSeries(
            array_map(static fn (array $row): array => ['label' => $row['name'], 'total' => $row['favorites_count']], $destinationRepository->findMostFavoritedDestinations(6))
        );
        $topReservedSeries = $this->buildMetricSeries(
            array_map(static fn (array $row): array => ['label' => $row['name'], 'total' => $row['reservations_count']], $destinationRepository->findMostReservedDestinations(6))
        );
        $topRated = $avisRepository->findTopRatedDestinations(6);
        $activitySeries = $this->buildDualMonthlySeries($monthlyReservations, $monthlyReviews);

        return $this->render('destination/admin/statistics.html.twig', [
            'summary' => [
                'total_destinations' => $totalDestinations,
                'active_destinations' => $activeDestinations,
                'archived_destinations' => $archivedDestinations,
                'total_ratings' => $totalRatings,
                'average_rating' => $averageRating,
                'rating_users' => $ratingUsers,
                'favorite_links' => $favoriteLinks,
                'favorite_users' => $favoriteUsers,
                'favorited_destinations' => $favoritedDestinations,
            ],
            'status_series' => $statusSeries,
            'region_series' => $regionSeries,
            'type_series' => $typeSeries,
            'review_series' => $reviewSeries,
            'favorites_series' => $favoritesSeries,
            'top_reserved_series' => $topReservedSeries,
            'top_rated' => $topRated,
            'activity_series' => $activitySeries,
            'activity_line_points_reservations' => $this->buildLinePoints($activitySeries, 'reservations_height'),
            'activity_line_points_reviews' => $this->buildLinePoints($activitySeries, 'reviews_height'),
        ]);
    }

    #[Route('/graphiques', name: 'app_destination_charts', methods: ['GET'])]
    public function charts(
        Request $request,
        DestinationRepository $destinationRepository,
        AvisRepository $avisRepository,
        ReservationRepository $reservationRepository,
        LegacySessionAuth $legacyAuth,
        ChartBuilderInterface $chartBuilder,
    ): Response {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
            return $response;
        }

        $totalDestinations = $destinationRepository->count([]);
        $archivedDestinations = $destinationRepository->countArchived();
        $activeDestinations = max(0, $totalDestinations - $archivedDestinations);
        $averageRating = $avisRepository->getGlobalAverageNote();
        $ratingUsers = $avisRepository->countDistinctUsers();
        $favoriteLinks = $destinationRepository->countFavoritesTotal();

        $statusRows = $destinationRepository->countByStatus();
        $regionRows = $destinationRepository->countByRegion();
        $typeRows = $destinationRepository->countByType();
        $reviewRows = $avisRepository->countByNote();
        $favoritesRows = array_map(
            static fn (array $row): array => ['label' => $row['name'], 'total' => $row['favorites_count']],
            $destinationRepository->findMostFavoritedDestinations(6)
        );
        $reservedRows = array_map(
            static fn (array $row): array => ['label' => $row['name'], 'total' => $row['reservations_count']],
            $destinationRepository->findMostReservedDestinations(6)
        );
        $activityRows = $this->buildDualMonthlySeries(
            $reservationRepository->countByMonth(),
            $avisRepository->countByMonth()
        );

        $activityChart = $chartBuilder->createChart(Chart::TYPE_LINE);
        $activityChart->setData([
            'labels' => array_map(static fn (array $row): string => (string) $row['label'], $activityRows),
            'datasets' => [
                [
                    'label' => 'Reservations',
                    'data' => array_map(static fn (array $row): int => (int) $row['reservations'], $activityRows),
                    'borderColor' => '#0f766e',
                    'backgroundColor' => 'rgba(15, 118, 110, 0.18)',
                    'fill' => true,
                    'tension' => 0.35,
                ],
                [
                    'label' => 'Ratings',
                    'data' => array_map(static fn (array $row): int => (int) $row['reviews'], $activityRows),
                    'borderColor' => '#f97316',
                    'backgroundColor' => 'rgba(249, 115, 22, 0.15)',
                    'fill' => true,
                    'tension' => 0.35,
                ],
            ],
        ]);
        $activityChart->setOptions($this->buildChartOptions('Activite destination'));

        $statusChart = $chartBuilder->createChart(Chart::TYPE_DOUGHNUT);
        $statusChart->setData($this->buildSingleDatasetChartData(
            $statusRows,
            'statut',
            'total',
            ['#0f766e', '#f97316', '#7c3aed', '#ef4444', '#64748b'],
            'Destinations'
        ));
        $statusChart->setOptions($this->buildChartOptions('Statut des destinations', true));

        $regionChart = $chartBuilder->createChart(Chart::TYPE_BAR);
        $regionChart->setData($this->buildSingleDatasetChartData(
            $regionRows,
            'label',
            'total',
            ['#14b8a6', '#0ea5e9', '#6366f1', '#8b5cf6', '#ec4899', '#f97316', '#84cc16', '#facc15'],
            'Destinations'
        ));
        $regionChart->setOptions($this->buildChartOptions('Destinations par region', false, true));

        $typeChart = $chartBuilder->createChart(Chart::TYPE_BAR);
        $typeChart->setData($this->buildSingleDatasetChartData(
            $typeRows,
            'label',
            'total',
            ['#f97316', '#fb7185', '#a855f7', '#0ea5e9', '#22c55e', '#f59e0b', '#14b8a6', '#8b5cf6'],
            'Types'
        ));
        $typeChart->setOptions($this->buildChartOptions('Destinations par type'));

        $ratingsChart = $chartBuilder->createChart(Chart::TYPE_BAR);
        $ratingsChart->setData($this->buildSingleDatasetChartData(
            array_map(static fn (array $row): array => ['label' => $row['note'].'/5', 'total' => $row['total']], $reviewRows),
            'label',
            'total',
            ['#f59e0b', '#f97316', '#ef4444', '#8b5cf6', '#0ea5e9'],
            'Avis'
        ));
        $ratingsChart->setOptions($this->buildChartOptions('Distribution des notes'));

        $favoritesChart = $chartBuilder->createChart(Chart::TYPE_BAR);
        $favoritesChart->setData($this->buildSingleDatasetChartData(
            $favoritesRows,
            'label',
            'total',
            ['#ec4899', '#f97316', '#f59e0b', '#22c55e', '#0ea5e9', '#6366f1'],
            'Favoris'
        ));
        $favoritesChart->setOptions($this->buildChartOptions('Top destinations favorites'));

        $reservationsChart = $chartBuilder->createChart(Chart::TYPE_BAR);
        $reservationsChart->setData($this->buildSingleDatasetChartData(
            $reservedRows,
            'label',
            'total',
            ['#0f766e', '#14b8a6', '#22c55e', '#84cc16', '#f59e0b', '#f97316'],
            'Reservations'
        ));
        $reservationsChart->setOptions($this->buildChartOptions('Top destinations reservees'));

        return $this->render('destination/admin/charts.html.twig', [
            'summary' => [
                'total_destinations' => $totalDestinations,
                'active_destinations' => $activeDestinations,
                'archived_destinations' => $archivedDestinations,
                'average_rating' => $averageRating,
                'rating_users' => $ratingUsers,
                'favorite_links' => $favoriteLinks,
            ],
            'activity_chart' => $activityChart->createView(),
            'status_chart' => $statusChart->createView(),
            'region_chart' => $regionChart->createView(),
            'type_chart' => $typeChart->createView(),
            'ratings_chart' => $ratingsChart->createView(),
            'favorites_chart' => $favoritesChart->createView(),
            'reservations_chart' => $reservationsChart->createView(),
        ]);
    }

    #[Route('/new', name: 'app_destination_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        SluggerInterface $slugger,
        TypeDestinationRepository $typeDestinationRepository,
        LegacySessionAuth $legacyAuth,
    ): Response {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
            return $response;
        }

        $destination = new Destination();
        if (null === $destination->getTypeDestination()) {
            $destination->setTypeDestination($typeDestinationRepository->findOneBy([], ['id' => 'ASC']));
        }
        $form = $this->createForm(DestinationType::class, $destination);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($destination);
            $entityManager->flush();
            $this->addFlash('success', 'Destination ajoutee avec succes.');

            return $this->redirectToRoute('app_destination_index');
        }

        return $this->render('destination/admin/new.html.twig', [
            'form' => $form,
            'destination' => $destination,
        ]);
    }

    #[Route('/{id<\d+>}', name: 'app_destination_show', methods: ['GET'])]
    public function show(Request $request, Destination $destination, LegacySessionAuth $legacyAuth): Response
    {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
            return $response;
        }

        return $this->render('destination/admin/show.html.twig', [
            'destination' => $destination,
        ]);
    }

    #[Route('/{id<\d+>}/edit', name: 'app_destination_edit', methods: ['GET', 'POST'])]
    public function edit(
        Request $request,
        Destination $destination,
        EntityManagerInterface $entityManager,
        SluggerInterface $slugger,
        LegacySessionAuth $legacyAuth,
    ): Response {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
            return $response;
        }

        // Normalize legacy values before building the form so old records are preselected correctly.
        $destination
            ->setRegion($destination->getRegion())
            ->setDifficulte($destination->getDifficulte())
            ->setStatut($destination->getStatut());

        $form = $this->createForm(DestinationType::class, $destination);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'Destination modifiee avec succes.');

            if ($request->query->get('return_to') === 'calendar') {
                $m = $destination->getDateVoyage() ? $destination->getDateVoyage()->format('n') : date('n');
                $y = $destination->getDateVoyage() ? $destination->getDateVoyage()->format('Y') : date('Y');
                return $this->redirectToRoute('app_destination_calendar', ['month' => $m, 'year' => $y]);
            }
            return $this->redirectToRoute('app_destination_index');
        }

        return $this->render('destination/admin/edit.html.twig', [
            'form' => $form,
            'destination' => $destination,
        ]);
    }

    #[Route('/{id<\d+>}', name: 'app_destination_delete', methods: ['POST'])]
    public function delete(
        Request $request,
        Destination $destination,
        EntityManagerInterface $entityManager,
        LegacySessionAuth $legacyAuth,
    ): Response {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
            return $response;
        }

        if ($this->isCsrfTokenValid('delete_destination', (string) $request->request->get('_token'))) {
            $destination->setStatut('Archive');
            $entityManager->flush();
            $this->addFlash('success', 'Destination supprimee avec succes. Elle ne sera plus visible au client.');
        }

        if ($request->query->get('return_to') === 'calendar') {
            $m = $destination->getDateVoyage() ? $destination->getDateVoyage()->format('n') : date('n');
            $y = $destination->getDateVoyage() ? $destination->getDateVoyage()->format('Y') : date('Y');
            return $this->redirectToRoute('app_destination_calendar', ['month' => $m, 'year' => $y]);
        }
        return $this->redirectToRoute('app_destination_index');
    }



    /**
     * @param array<int, array<string, mixed>> $rows
     *
     * @return array<int, array{label: string, total: int, percent: int}>
     */
    private function buildMetricSeries(array $rows, string $labelKey = 'label', ?callable $labelFormatter = null): array
    {
        if ([] === $rows) {
            return [];
        }

        $max = max(1, ...array_map(static fn (array $row): int => (int) ($row['total'] ?? 0), $rows));

        return array_map(static function (array $row) use ($labelKey, $labelFormatter, $max): array {
            $label = (string) ($row[$labelKey] ?? '');
            $total = (int) ($row['total'] ?? 0);

            return [
                'label' => $labelFormatter ? (string) $labelFormatter($label) : $label,
                'total' => $total,
                'percent' => max(10, (int) round(($total / $max) * 100)),
            ];
        }, $rows);
    }

    /**
     * @param array<int, array{statut: string, total: int}> $rows
     *
     * @return array<int, array{label: string, total: int, percent: int, tone: string}>
     */
    private function buildBreakdownSeries(array $rows, string $key): array
    {
        if ([] === $rows) {
            return [];
        }

        $total = array_sum(array_map(static fn (array $row): int => (int) $row['total'], $rows));

        return array_map(static function (array $row) use ($key, $total): array {
            $label = (string) ($row[$key] ?? 'Inconnu');
            $count = (int) ($row['total'] ?? 0);
            $tone = match (mb_strtolower($label)) {
                'ouvert' => 'confirmed',
                'archive' => 'danger',
                'en attente' => 'pending',
                default => 'neutral',
            };

            return [
                'label' => $label,
                'total' => $count,
                'percent' => $total > 0 ? (int) round(($count / $total) * 100) : 0,
                'tone' => $tone,
            ];
        }, $rows);
    }

    /**
     * @param array<int, array{label: string, total: int}> $reservations
     * @param array<int, array{label: string, total: int}> $reviews
     *
     * @return array<int, array{label: string, reservations: int, reviews: int, reservations_height: int, reviews_height: int}>
     */
    private function buildDualMonthlySeries(array $reservations, array $reviews): array
    {
        $reviewMap = [];
        foreach ($reviews as $row) {
            $reviewMap[$row['label']] = (int) $row['total'];
        }

        $series = [];
        foreach ($reservations as $row) {
            $label = (string) $row['label'];
            $series[] = [
                'label' => $label,
                'reservations' => (int) $row['total'],
                'reviews' => $reviewMap[$label] ?? 0,
            ];
        }

        $max = 1;
        foreach ($series as $row) {
            $max = max($max, $row['reservations'], $row['reviews']);
        }

        return array_map(static function (array $row) use ($max): array {
            $row['reservations_height'] = max(10, (int) round(($row['reservations'] / $max) * 100));
            $row['reviews_height'] = max(10, (int) round(($row['reviews'] / $max) * 100));

            return $row;
        }, $series);
    }

    /**
     * @param array<int, array<string, int|string>> $series
     */
    private function buildLinePoints(array $series, string $heightKey): string
    {
        if ([] === $series) {
            return '';
        }

        $width = 620;
        $height = self::CHART_HEIGHT;
        $count = count($series);
        $stepX = $count > 1 ? $width / ($count - 1) : $width;
        $points = [];

        foreach ($series as $index => $row) {
            $x = (int) round($index * $stepX);
            $barHeight = (int) ($row[$heightKey] ?? 0);
            $y = (int) round($height - (($barHeight / 100) * ($height - 24)) - 12);
            $points[] = $x.','.$y;
        }

        return implode(' ', $points);
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     * @param string[] $colors
     *
     * @return array<string, mixed>
     */
    private function buildSingleDatasetChartData(
        array $rows,
        string $labelKey,
        string $valueKey,
        array $colors,
        string $datasetLabel,
    ): array {
        return [
            'labels' => array_map(static fn (array $row): string => (string) ($row[$labelKey] ?? ''), $rows),
            'datasets' => [
                [
                    'label' => $datasetLabel,
                    'data' => array_map(static fn (array $row): int => (int) ($row[$valueKey] ?? 0), $rows),
                    'backgroundColor' => $colors,
                    'borderRadius' => 14,
                    'maxBarThickness' => 42,
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildChartOptions(string $title, bool $isCircular = false, bool $horizontal = false): array
    {
        $options = [
            'responsive' => true,
            'maintainAspectRatio' => false,
            'plugins' => [
                'legend' => [
                    'display' => true,
                    'position' => $isCircular ? 'bottom' : 'top',
                    'labels' => [
                        'usePointStyle' => true,
                    ],
                ],
                'title' => [
                    'display' => true,
                    'text' => $title,
                ],
            ],
        ];

        if (!$isCircular) {
            $options['scales'] = [
                'y' => [
                    'beginAtZero' => true,
                    'ticks' => [
                        'precision' => 0,
                    ],
                    'grid' => [
                        'color' => 'rgba(148, 163, 184, 0.18)',
                    ],
                ],
                'x' => [
                    'grid' => [
                        'display' => false,
                    ],
                ],
            ];
        }

        if ($horizontal) {
            $options['indexAxis'] = 'y';
        }

        return $options;
    }

    #[Route('/calendrier', name: 'app_destination_calendar', methods: ['GET'])]
    public function calendar(
        Request $request,
        DestinationRepository $destinationRepository,
        LegacySessionAuth $legacyAuth
    ): Response {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
            return $response;
        }

        $month = max(1, min(12, $request->query->getInt('month', (int) date('n'))));
        $year = $request->query->getInt('year', (int) date('Y'));
        
        $allDestinations = $destinationRepository->createQueryBuilder('d')
            ->where('d.statut != :archived OR d.statut IS NULL')
            ->setParameter('archived', 'Archive')
            ->orderBy('d.dateVoyage', 'ASC')
            ->getQuery()
            ->getResult();
        $destinations = [];
        foreach ($allDestinations as $dest) {
            $date = $dest->getDateVoyage();
            if ($date && (int)$date->format('Y') === $year && (int)$date->format('n') === $month) {
                $destinations[] = $dest;
            }
        }

        $calendarDays = [];

        foreach ($destinations as $destination) {
            $dayKey = $destination->getDateVoyage()?->format('Y-m-d');
            if (!$dayKey) {
                continue;
            }

            $calendarDays[$dayKey][] = $destination;
        }

        $current = new \DateTimeImmutable(sprintf('%04d-%02d-01', $year, $month));
        $prev = $current->modify('-1 month');
        $next = $current->modify('+1 month');

        return $this->render('destination/admin/calendar.html.twig', [
            'current' => $current,
            'prev' => $prev,
            'next' => $next,
            'calendar_days' => $calendarDays,
            'destinations' => $destinations,
        ]);
    }
}
