<?php

namespace App\Controller\Destination;

use App\Entity\Destination\Destination;
use App\Form\Destination\DestinationType;
use App\Repository\AvisRepository;
use App\Repository\DestinationRepository;
use App\Repository\ReservationRepository;
use App\Repository\TypeDestinationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\String\Slugger\SluggerInterface;

#[Route('/admin/destination')]
final class DestinationController extends AbstractController
{
    private const CHART_HEIGHT = 220;

    #[Route('', name: 'app_destination_index', methods: ['GET'])]
    public function index(
        Request $request,
        DestinationRepository $destinationRepository,
        TypeDestinationRepository $typeDestinationRepository
    ): Response {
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

        if ($request->isXmlHttpRequest()) {
            return $this->render('destination/_results.html.twig', [
                'destinations' => $destinations,
            ]);
        }

        return $this->render('destination/index.html.twig', [
            'destinations' => $destinations,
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
        DestinationRepository $destinationRepository,
        AvisRepository $avisRepository,
        ReservationRepository $reservationRepository
    ): Response {
        $totalDestinations = $destinationRepository->countVisibleForFront();
        $archivedDestinations = $destinationRepository->countArchived();
        $activeDestinations = $totalDestinations;
        $averageRating = $avisRepository->getGlobalAverageNote(true);
        $ratingUsers = $avisRepository->countDistinctUsers(true);
        $favoritesSummary = $destinationRepository->getFavoritesSummary(true);
        $monthlyReservations = $reservationRepository->countByMonth(6, true);
        $monthlyReviews = $avisRepository->countByMonth(6, true);

        $statusSeries = $this->buildBreakdownSeries($destinationRepository->countByStatus(true), 'statut');
        $regionSeries = $this->buildMetricSeries($destinationRepository->countByRegion(8, true));
        $typeSeries = $this->buildMetricSeries($destinationRepository->countByType(8, true));
        $reviewRows = $avisRepository->countByNote(true);
        $reviewSeries = $this->buildMetricSeries($reviewRows, 'note', static fn (string $label): string => $label.'/5');
        $totalRatings = array_sum(array_map(static fn (array $row): int => (int) $row['total'], $reviewRows));
        $favoritesSeries = $this->buildMetricSeries(
            array_map(static fn (array $row): array => ['label' => $row['name'], 'total' => $row['favorites_count']], $destinationRepository->findMostFavoritedDestinations(6, true))
        );
        $topReservedSeries = $this->buildMetricSeries(
            array_map(static fn (array $row): array => ['label' => $row['name'], 'total' => $row['reservations_count']], $destinationRepository->findMostReservedDestinations(6, true))
        );
        $activitySeries = $this->buildDualMonthlySeries($monthlyReservations, $monthlyReviews);

        return $this->render('destination/admin/statistics.html.twig', [
            'summary' => [
                'total_destinations' => $totalDestinations,
                'active_destinations' => $activeDestinations,
                'archived_destinations' => $archivedDestinations,
                'total_ratings' => $totalRatings,
                'average_rating' => $averageRating,
                'rating_users' => $ratingUsers,
                'favorite_links' => $favoritesSummary['total_links'],
                'favorite_users' => $favoritesSummary['distinct_users'],
                'favorited_destinations' => $favoritesSummary['distinct_destinations'],
            ],
            'status_series' => $statusSeries,
            'region_series' => $regionSeries,
            'type_series' => $typeSeries,
            'review_series' => $reviewSeries,
            'favorites_series' => $favoritesSeries,
            'top_reserved_series' => $topReservedSeries,
            'top_rated' => $avisRepository->findTopRatedDestinations(6),
            'activity_series' => $activitySeries,
            'activity_line_points_reservations' => $this->buildLinePoints($activitySeries, 'reservations_height'),
            'activity_line_points_reviews' => $this->buildLinePoints($activitySeries, 'reviews_height'),
        ]);
    }

    #[Route('/graphiques', name: 'app_destination_charts', methods: ['GET'])]
    public function charts(
        DestinationRepository $destinationRepository,
        AvisRepository $avisRepository,
        ReservationRepository $reservationRepository
    ): Response {
        $totalDestinations = $destinationRepository->countVisibleForFront();
        $archivedDestinations = $destinationRepository->countArchived();
        $activeDestinations = $totalDestinations;
        $averageRating = $avisRepository->getGlobalAverageNote(true);
        $ratingUsers = $avisRepository->countDistinctUsers(true);
        $favoriteLinks = $destinationRepository->getFavoritesSummary(true)['total_links'];

        $activityRows = $this->buildDualMonthlySeries(
            $reservationRepository->countByMonth(6, true),
            $avisRepository->countByMonth(6, true)
        );
        $statusRows = $destinationRepository->countByStatus(true);
        $regionRows = $destinationRepository->countByRegion(8, true);
        $typeRows = $destinationRepository->countByType(8, true);
        $reviewRows = $avisRepository->countByNote(true);
        $favoritesRows = array_map(
            static fn (array $row): array => ['label' => $row['name'], 'total' => $row['favorites_count']],
            $destinationRepository->findMostFavoritedDestinations(6, true)
        );
        $reservedRows = array_map(
            static fn (array $row): array => ['label' => $row['name'], 'total' => $row['reservations_count']],
            $destinationRepository->findMostReservedDestinations(6, true)
        );

        return $this->render('destination/admin/charts.html.twig', [
            'summary' => [
                'total_destinations' => $totalDestinations,
                'active_destinations' => $activeDestinations,
                'archived_destinations' => $archivedDestinations,
                'average_rating' => $averageRating,
                'rating_users' => $ratingUsers,
                'favorite_links' => $favoriteLinks,
            ],
            'activity_chart' => $this->buildChartConfig('line', [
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
            ], $this->buildChartOptions('Activite destination')),
            'status_chart' => $this->buildChartConfig('doughnut', $this->buildSingleDatasetChartData(
                $statusRows,
                'statut',
                'total',
                ['#0f766e', '#f97316', '#7c3aed', '#ef4444', '#64748b'],
                'Destinations'
            ), $this->buildChartOptions('Statut des destinations', true)),
            'region_chart' => $this->buildChartConfig('bar', $this->buildSingleDatasetChartData(
                $regionRows,
                'label',
                'total',
                ['#14b8a6', '#0ea5e9', '#6366f1', '#8b5cf6', '#ec4899', '#f97316', '#84cc16', '#facc15'],
                'Destinations'
            ), $this->buildChartOptions('Destinations par region', false, true)),
            'type_chart' => $this->buildChartConfig('bar', $this->buildSingleDatasetChartData(
                $typeRows,
                'label',
                'total',
                ['#f97316', '#fb7185', '#a855f7', '#0ea5e9', '#22c55e', '#f59e0b', '#14b8a6', '#8b5cf6'],
                'Types'
            ), $this->buildChartOptions('Destinations par type')),
            'ratings_chart' => $this->buildChartConfig('bar', $this->buildSingleDatasetChartData(
                array_map(static fn (array $row): array => ['label' => $row['note'].'/5', 'total' => $row['total']], $reviewRows),
                'label',
                'total',
                ['#f59e0b', '#f97316', '#ef4444', '#8b5cf6', '#0ea5e9'],
                'Avis'
            ), $this->buildChartOptions('Distribution des notes')),
            'favorites_chart' => $this->buildChartConfig('bar', $this->buildSingleDatasetChartData(
                $favoritesRows,
                'label',
                'total',
                ['#ec4899', '#f97316', '#f59e0b', '#22c55e', '#0ea5e9', '#6366f1'],
                'Favoris'
            ), $this->buildChartOptions('Top destinations favorites')),
            'reservations_chart' => $this->buildChartConfig('bar', $this->buildSingleDatasetChartData(
                $reservedRows,
                'label',
                'total',
                ['#0f766e', '#14b8a6', '#22c55e', '#84cc16', '#f59e0b', '#f97316'],
                'Reservations'
            ), $this->buildChartOptions('Top destinations reservees')),
        ]);
    }

    #[Route('/new', name: 'app_destination_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        SluggerInterface $slugger,
        TypeDestinationRepository $typeDestinationRepository
    ): Response {
        $destination = new Destination();
        $firstType = $typeDestinationRepository->findOneBy([], ['id' => 'ASC']);
        if (null === $firstType) {
            $this->addFlash('error', 'Ajoutez d abord un type de destination avant de creer une destination.');

            return $this->redirectToRoute('app_type_destination_new');
        }

        if (null === $destination->getTypeDestination()) {
            $destination->setTypeDestination($firstType);
        }
        $form = $this->createForm(DestinationType::class, $destination);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            $this->applyImageInput($form, $destination, $slugger);
        }

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($destination);
            $entityManager->flush();
            $this->addFlash('success', 'Destination ajoutee avec succes.');

            return $this->redirectToRoute('app_destination_index');
        }

        return $this->render('destination/new.html.twig', [
            'form' => $form,
            'destination' => $destination,
        ]);
    }

    #[Route('/{id<\d+>}', name: 'app_destination_show', methods: ['GET'])]
    public function show(Destination $destination): Response
    {
        return $this->render('destination/show.html.twig', [
            'destination' => $destination,
        ]);
    }

    #[Route('/{id<\d+>}/edit', name: 'app_destination_edit', methods: ['GET', 'POST'])]
    public function edit(
        Request $request,
        Destination $destination,
        EntityManagerInterface $entityManager,
        SluggerInterface $slugger
    ): Response {
        $form = $this->createForm(DestinationType::class, $destination);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            $this->applyImageInput($form, $destination, $slugger);
        }

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'Destination modifiee avec succes.');

            return $this->redirectToRoute('app_destination_index');
        }

        return $this->render('destination/edit.html.twig', [
            'form' => $form,
            'destination' => $destination,
        ]);
    }

    #[Route('/{id<\d+>}', name: 'app_destination_delete', methods: ['POST'])]
    public function delete(
        Request $request,
        Destination $destination,
        EntityManagerInterface $entityManager
    ): Response {
        if ($this->isCsrfTokenValid('delete_destination_' . $destination->getId(), (string) $request->request->get('_token'))) {
            $destination->setStatut('Archive');
            $entityManager->flush();
            $this->addFlash('success', 'Destination supprimee avec succes. Elle ne sera plus visible au client.');
        }

        return $this->redirectToRoute('app_destination_index');
    }

    #[Route('/calendrier', name: 'app_destination_calendar', methods: ['GET'])]
    public function calendar(Request $request, DestinationRepository $destinationRepository): Response
    {
        $month = max(1, min(12, $request->query->getInt('month', (int) date('n'))));
        $year = $request->query->getInt('year', (int) date('Y'));
        $destinations = $destinationRepository->findVisibleForMonth($year, $month);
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
     * @param array<int, array<string, mixed>> $rows
     *
     * @return array<int, array{label: string, total: int, percent: int, tone: string}>
     */
    private function buildBreakdownSeries(array $rows, string $key): array
    {
        if ([] === $rows) {
            return [];
        }

        $total = array_sum(array_map(static fn (array $row): int => (int) ($row['total'] ?? 0), $rows));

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
            $reviewMap[(string) $row['label']] = (int) $row['total'];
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

    /**
     * @param array<string, mixed> $data
     * @param array<string, mixed> $options
     *
     * @return array{type: string, data: array<string, mixed>, options: array<string, mixed>}
     */
    private function buildChartConfig(string $type, array $data, array $options): array
    {
        return [
            'type' => $type,
            'data' => $data,
            'options' => $options,
        ];
    }

    private function applyImageInput(FormInterface $form, Destination $destination, SluggerInterface $slugger): void
    {
        /** @var UploadedFile|null $uploadedFile */
        $uploadedFile = $form->get('imageFile')->getData();

        if ($uploadedFile instanceof UploadedFile) {
            try {
                $this->handleImageUpload($uploadedFile, $destination, $slugger);
            } catch (\Throwable $exception) {
                $form->get('imageFile')->addError(new FormError('Upload image impossible. Verifiez le fichier et reessayez.'));
            }

            return;
        }

        $rawImage = trim((string) $destination->getImage());
        if ('' === $rawImage) {
            $destination->setImage(null);

            return;
        }

        $normalizedImage = $this->normalizeImagePath($rawImage);
        if (null === $normalizedImage) {
            $form->get('image')->addError(new FormError('URL/chemin image invalide. Utilisez une URL http(s) ou un chemin commençant par /uploads/.'));

            return;
        }

        $destination->setImage($normalizedImage);
    }

    private function handleImageUpload(?UploadedFile $uploadedFile, Destination $destination, SluggerInterface $slugger): void
    {
        if (!$uploadedFile instanceof UploadedFile) {
            return;
        }

        $originalFilename = pathinfo($uploadedFile->getClientOriginalName(), PATHINFO_FILENAME);
        $safeFilename = (string) $slugger->slug($originalFilename);
        $extension = $uploadedFile->guessExtension() ?: 'bin';
        $newFilename = $safeFilename . '-' . uniqid('', true) . '.' . $extension;
        $targetDirectory = $this->getParameter('kernel.project_dir') . '/public/uploads/destinations';

        if (!is_dir($targetDirectory)) {
            mkdir($targetDirectory, 0777, true);
        }

        $uploadedFile->move($targetDirectory, $newFilename);
        $destination->setImage('/uploads/destinations/' . $newFilename);
    }

    private function normalizeImagePath(string $rawPath): ?string
    {
        $path = trim(str_replace('\\', '/', $rawPath));
        if ('' === $path) {
            return null;
        }

        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }

        if (str_starts_with($path, '/uploads/')) {
            return $path;
        }

        if (str_starts_with($path, 'uploads/')) {
            return '/' . $path;
        }

        if (str_starts_with($path, '/tunivoyage_uploads/')) {
            return $path;
        }

        if (str_starts_with($path, 'tunivoyage_uploads/')) {
            return '/' . $path;
        }

        // If only a filename with extension is provided, assume destination uploads folder.
        if (!str_contains($path, '/') && preg_match('/\.(png|jpe?g|webp|gif|bmp|svg)$/i', $path)) {
            return '/uploads/destinations/' . $path;
        }

        return null;
    }
}
