<?php

namespace App\Controller\Destination;

use App\Entity\Destination\Avis;
use App\Entity\Destination\Destination;
use App\Entity\Utilisateur\User;
use App\Form\Destination\AvisType;
use App\Form\Utilisateur\ProfileType;
use App\Repository\AvisRepository;
use App\Repository\DestinationRepository;
use App\Repository\ReservationRepository;
use App\Service\LocationLookupService;
use App\Service\WeatherService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ClientController extends AbstractController
{
    #[Route('/destinations', name: 'app_client_destination_index', methods: ['GET'])]
    public function destinations(
        Request $request,
        DestinationRepository $destinationRepository,
        \App\Repository\TypeDestinationRepository $typeDestinationRepository
    ): Response {
        $search = trim((string) $request->query->get('search', ''));
        $region = trim((string) $request->query->get('region', ''));
        $difficulte = trim((string) $request->query->get('difficulte', ''));
        $rawTypeId = $request->query->get('type', '');
        $typeId = is_scalar($rawTypeId) && ctype_digit((string) $rawTypeId) ? (int) $rawTypeId : 0;
        $ville = trim((string) $request->query->get('ville', ''));
        $dateFrom = trim((string) $request->query->get('date_from', ''));
        $dateTo = trim((string) $request->query->get('date_to', ''));
        $noteMin = $request->query->get('note_min');
        $destinations = $destinationRepository->findByFilters(
            $search ?: null,
            $region ?: null,
            $difficulte ?: null,
            $typeId > 0 ? $typeId : null,
            $ville ?: null,
            null,
            $dateFrom ?: null,
            $dateTo ?: null,
            '' !== (string) $noteMin ? (float) $noteMin : null
        );

        if ($request->isXmlHttpRequest()) {
            return $this->render('client/_destination_results.html.twig', [
                'destinations' => $destinations,
                'favorite_ids' => $this->getFavoriteDestinationIds(),
            ]);
        }

        return $this->render('client/destination_index.html.twig', [
            'destinations' => $destinations,
            'favorite_ids' => $this->getFavoriteDestinationIds(),
            'filters' => [
                'search' => $search,
                'region' => $region,
                'difficulte' => $difficulte,
                'type' => $typeId,
                'ville' => $ville,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'note_min' => (string) $noteMin,
            ],
            'regions' => $destinationRepository->findDistinctRegions(),
            'difficultes' => $destinationRepository->findDistinctDifficultes(),
            'types' => $typeDestinationRepository->findBy([], ['nom' => 'ASC']),
        ]);
    }

    #[Route('/destinations/{id}', name: 'app_client_destination_show', methods: ['GET', 'POST'])]
    public function destinationShow(
        Request $request,
        Destination $destination,
        AvisRepository $avisRepository,
        ReservationRepository $reservationRepository,
        EntityManagerInterface $entityManager
    ): Response {
        if ($destination->getStatut() === 'Archive') {
            throw $this->createNotFoundException();
        }

        /** @var User|null $user */
        $user = $this->getUser();
        $canReview = false;
        $avis = null;
        $isFavorite = false;

        if ($user instanceof User) {
            $canReview = true;
            $avis = $avisRepository->findOneByDestinationAndUser($destination, $user) ?? new Avis();
            $avis->setDestination($destination);
            $avis->setUser($user);
            $isFavorite = $user->hasFavoriteDestination($destination);
        }

        $form = null;
        if ($user instanceof User) {
            $form = $this->createForm(AvisType::class, $avis);
            $form->handleRequest($request);
        }

        if ($user instanceof User && $canReview && $form && $form->isSubmitted() && $form->isValid()) {
            if (null === $avis->getId()) {
                $entityManager->persist($avis);
            }

            $entityManager->flush();
            $avisRepository->refreshDestinationAverage($destination);
            $entityManager->persist($destination);
            $entityManager->flush();
            $this->addFlash('success', 'Votre avis a ete enregistre.');

            return $this->redirectToRoute('app_client_destination_show', ['id' => $destination->getId()]);
        }

        return $this->render('client/destination_show.html.twig', [
            'destination' => $destination,
            'avis_list' => $avisRepository->findByDestination($destination),
            'avis_form' => $form,
            'can_review' => $canReview,
            'is_favorite' => $isFavorite,
        ]);
    }

    #[Route('/mes-favoris', name: 'app_client_favorites', methods: ['GET'])]
    public function favorites(DestinationRepository $destinationRepository): Response
    {
        /** @var User|null $user */
        $user = $this->getUser();

        if (!$user instanceof User) {
            return $this->redirectToRoute('app_login');
        }

        $destinations = $destinationRepository->findFavoritesForUser($user);

        return $this->render('client/favorites.html.twig', [
            'destinations' => $destinations,
            'favorite_ids' => $this->getFavoriteDestinationIds(),
        ]);
    }

    #[Route('/destinations/{id}/favori', name: 'app_client_destination_favorite_toggle', methods: ['POST'])]
    public function toggleFavorite(
        Request $request,
        Destination $destination,
        EntityManagerInterface $entityManager
    ): Response {
        /** @var User|null $user */
        $user = $this->getUser();

        if (!$user instanceof User) {
            if ($request->isXmlHttpRequest()) {
                return new JsonResponse([
                    'authenticated' => false,
                    'redirect' => $this->generateUrl('app_login'),
                ], Response::HTTP_UNAUTHORIZED);
            }

            return $this->redirectToRoute('app_login');
        }

        if (!$this->isCsrfTokenValid('favorite_destination_' . $destination->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $isFavorite = $user->hasFavoriteDestination($destination);
        if ($isFavorite) {
            $user->removeFavoriteDestination($destination);
        } else {
            $user->addFavoriteDestination($destination);
        }

        $entityManager->persist($user);
        $entityManager->flush();

        $favoriteState = !$isFavorite;
        $message = $favoriteState
            ? 'Destination ajoutee a vos favoris.'
            : 'Destination retiree de vos favoris.';

        if ($request->isXmlHttpRequest()) {
            return new JsonResponse([
                'authenticated' => true,
                'isFavorite' => $favoriteState,
                'message' => $message,
                'favoritesCount' => $user->getFavoriteDestinations()->count(),
            ]);
        }

        $this->addFlash('success', $message);

        return $this->redirect((string) ($request->request->get('redirect_to') ?: $this->generateUrl('app_client_destination_index')));
    }

    #[Route('/mes-reservations', name: 'app_client_my_reservations', methods: ['GET'])]
    public function myReservations(ReservationRepository $reservationRepository): Response
    {
        /** @var User|null $user */
        $user = $this->getUser();

        return $this->render('client/my_reservations.html.twig', [
            'reservations' => $user ? $reservationRepository->findByUserId((int) $user->getId()) : [],
        ]);
    }

    #[Route('/profil', name: 'app_client_profile', methods: ['GET', 'POST'])]
    public function profile(
        Request $request,
        EntityManagerInterface $entityManager,
        ReservationRepository $reservationRepository,
        AvisRepository $avisRepository
    ): Response {
        /** @var User|null $user */
        $user = $this->getUser();

        if (!$user instanceof User) {
            return $this->redirectToRoute('app_login');
        }

        $form = $this->createForm(ProfileType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $photoFile = $form->get('photo_file')->getData();
            $photoData = $form->get('photo_data')->getData();

            if ($photoFile || $photoData) {
                $newFilename = null;
                $publicDir = $this->getParameter('kernel.project_dir') . '/public';
                $uploadDir = $publicDir . '/tunivoyage_uploads/profiles';
                
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }

                if ($photoFile) {
                    $extension = $photoFile->guessExtension() ?? 'jpg';
                    $newFilename = 'profile_' . uniqid() . '.' . $extension;
                    $photoFile->move($uploadDir, $newFilename);
                } elseif ($photoData) {
                    $newFilename = 'profile_' . uniqid() . '.jpg';
                    $data = base64_decode(preg_replace('#^data:image/\w+;base64,#i', '', (string)$photoData));
                    file_put_contents($uploadDir . '/' . $newFilename, $data);
                }

                if ($newFilename) {
                    $user->setPhotoProfil('tunivoyage_uploads/profiles/' . $newFilename);
                }
            }

            $entityManager->flush();
            $this->addFlash('success', 'Profil mis a jour avec succes.');

            return $this->redirectToRoute('app_client_profile');
        }

        $reservations = $reservationRepository->findByUserId((int) $user->getId());
        $avis = $avisRepository->findByUser($user);
        $averageGiven = 0.0;

        if ([] !== $avis) {
            $averageGiven = round(array_sum(array_map(static fn(Avis $item): int => (int) $item->getNote(), $avis)) / count($avis), 1);
        }

        return $this->render('client/profile.html.twig', [
            'form' => $form->createView(),
            'reservations' => $reservations,
            'avis' => $avis,
            'stats' => [
                'reservations' => count($reservations),
                'avis' => count($avis),
                'average_given' => $averageGiven,
            ],
        ]);
    }

    #[Route('/calendrier-voyages', name: 'app_client_calendar', methods: ['GET'])]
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

        return $this->render('client/calendar.html.twig', [
            'current' => $current,
            'prev' => $prev,
            'next' => $next,
            'calendar_days' => $calendarDays,
            'destinations' => $destinations,
        ]);
    }

    #[Route('/destinations/{id}/weather', name: 'app_client_destination_weather', methods: ['GET'])]
    public function destinationWeather(
        Destination $destination,
        LocationLookupService $locationLookupService,
        WeatherService $weatherService
    ): JsonResponse {
        $location = $locationLookupService->geocodeDestination(
            (string) $destination->getAdresse(),
            (string) $destination->getVille(),
            (string) $destination->getRegion()
        );

        if (null === $location) {
            $location = $locationLookupService->searchOne(trim(implode(', ', array_filter([
                (string) $destination->getNom(),
                (string) $destination->getVille(),
                (string) $destination->getRegion(),
                'Tunisia',
            ]))));
        }

        if (null === $location) {
            return $this->json(['error' => 'Localisation introuvable.'], Response::HTTP_NOT_FOUND);
        }

        $weather = $weatherService->getCurrentWeather($location['latitude'], $location['longitude']);
        if (null === $weather) {
            return $this->json(['error' => 'Meteo indisponible pour le moment.'], Response::HTTP_BAD_GATEWAY);
        }

        return $this->json([
            'location' => $location,
            'weather' => $weather,
            'generated_at' => (new \DateTimeImmutable())->format(\DateTimeInterface::ATOM),
        ]);
    }

    #[Route('/locations/search', name: 'app_location_search', methods: ['GET'])]
    public function locationSearch(Request $request, LocationLookupService $locationLookupService): JsonResponse
    {
        $query = trim((string) $request->query->get('q', ''));

        return $this->json([
            'results' => $locationLookupService->search($query),
        ]);
    }

    /**
     * @return int[]
     */
    private function getFavoriteDestinationIds(): array
    {
        /** @var User|null $user */
        $user = $this->getUser();

        if (!$user instanceof User) {
            return [];
        }

        return array_map(
            static fn(Destination $destination): int => (int) $destination->getId(),
            $user->getFavoriteDestinations()->toArray()
        );
    }

    #[Route('/client/destination/{id}/culture', name: 'app_client_destination_culture', methods: ['GET'])]
    public function destinationCulture(
        Destination $destination,
        GroqAiService $groqAiService
    ): JsonResponse {
        $info = $groqAiService->getCulturalInfo(
            (string) $destination->getNom(),
            (string) $destination->getRegion(),
            (string) $destination->getVille()
        );

        return $this->json([
            'info' => $info,
            'source' => 'Wikipedia'
        ]);
    }
}
