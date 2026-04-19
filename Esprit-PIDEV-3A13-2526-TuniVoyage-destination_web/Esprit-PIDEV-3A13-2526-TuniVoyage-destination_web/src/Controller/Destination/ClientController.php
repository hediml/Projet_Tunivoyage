<?php

namespace App\Controller\Destination;

use App\Entity\Avis;
use App\Entity\Destination;
use App\Entity\User;
use App\Controller\Shared\LegacySessionControllerTrait;
use App\Form\AvisType;
use App\Repository\AvisRepository;
use App\Repository\DestinationRepository;
use App\Repository\ReservationRepository;
use App\Repository\UserRepository;
use App\Security\LegacySessionAuth;
use App\Service\LocationLookupService;
use App\Service\WeatherService;
use Doctrine\ORM\EntityManagerInterface;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ClientController extends AbstractController
{
    use LegacySessionControllerTrait;

    #[Route('/destinations', name: 'app_client_destination_index', methods: ['GET'])]
    public function destinations(
        Request $request,
        DestinationRepository $destinationRepository,
        \App\Repository\TypeDestinationRepository $typeDestinationRepository,
        UserRepository $userRepository,
        LegacySessionAuth $legacyAuth,
        PaginatorInterface $paginator,
    ): Response
    {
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
        $pagination = $paginator->paginate(
            $destinations,
            max(1, $request->query->getInt('page', 1)),
            6
        );
        $user = $this->getLegacyAuthenticatedUser($legacyAuth, $userRepository);
        $favoriteIds = $user instanceof User
            ? array_map(static fn (Destination $favorite): int => (int) $favorite->getId(), $user->getFavoriteDestinations()->toArray())
            : [];

        if ($request->isXmlHttpRequest()) {
            return $this->render('destination/client/_results.html.twig', [
                'destinations' => $pagination,
                'favorite_ids' => $favoriteIds,
            ]);
        }

        return $this->render('destination/client/index.html.twig', [
            'destinations' => $pagination,
            'favorite_ids' => $favoriteIds,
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
        UserRepository $userRepository,
        LegacySessionAuth $legacyAuth,
        EntityManagerInterface $entityManager
    ): Response
    {
        if ($destination->getStatut() === 'Archive') {
            throw $this->createNotFoundException();
        }

        $user = $this->getLegacyAuthenticatedUser($legacyAuth, $userRepository);
        $canReview = false;
        $avis = null;

        if ($user instanceof User) {
            $canReview = true;
            $avis = $avisRepository->findOneByDestinationAndUser($destination, $user) ?? new Avis();
            $avis->setDestination($destination);
            $avis->setUser($user);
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

        return $this->render('destination/client/show.html.twig', [
            'destination' => $destination,
            'avis_list' => $avisRepository->findByDestination($destination),
            'avis_form' => $form,
            'can_review' => $canReview,
            'is_favorite' => $user instanceof User ? $user->getFavoriteDestinations()->contains($destination) : false,
        ]);
    }

    #[Route('/mes-reservations', name: 'app_client_my_reservations', methods: ['GET'])]
    public function myReservations(
        Request $request,
        ReservationRepository $reservationRepository,
        UserRepository $userRepository,
        LegacySessionAuth $legacyAuth
    ): Response
    {
        if ($response = $this->requireLegacyLogin($legacyAuth, $request)) {
            return $response;
        }

        $user = $this->getLegacyAuthenticatedUser($legacyAuth, $userRepository);
        if (!$user instanceof User) {
            return $this->redirect($legacyAuth->getLoginUrl($request->getRequestUri()));
        }

        return $this->render('reservation/client/my_reservations.html.twig', [
            'reservations' => $reservationRepository->findByUserId((int) $user->getId()),
        ]);
    }

    #[Route('/profil', name: 'app_client_profile', methods: ['GET', 'POST'])]
    public function profile(LegacySessionAuth $legacyAuth): Response
    {
        return $this->redirect($legacyAuth->getProfileUrl());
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

        return $this->render('destination/client/calendar.html.twig', [
            'current' => $current,
            'prev' => $prev,
            'next' => $next,
            'calendar_days' => $calendarDays,
            'destinations' => $destinations,
        ]);
    }

    #[Route('/mes-favoris', name: 'app_client_mes_favoris', methods: ['GET'])]
    public function mesFavoris(
        Request $request,
        UserRepository $userRepository,
        LegacySessionAuth $legacyAuth
    ): Response {
        if ($response = $this->requireLegacyLogin($legacyAuth, $request)) {
            return $response;
        }

        $user = $this->getLegacyAuthenticatedUser($legacyAuth, $userRepository);
        if (!$user instanceof User) {
            return $this->redirect($legacyAuth->getLoginUrl($request->getRequestUri()));
        }

        return $this->render('destination/client/favorites.html.twig', [
            'destinations' => $user->getFavoriteDestinations(),
        ]);
    }

    #[Route('/destinations/{id}/favorite', name: 'app_client_toggle_favorite', methods: ['POST'])]
    public function toggleFavorite(
        Destination $destination,
        Request $request,
        EntityManagerInterface $entityManager,
        UserRepository $userRepository,
        LegacySessionAuth $legacyAuth
    ): JsonResponse {
        if ($response = $this->requireLegacyLogin($legacyAuth, $request)) {
            return $this->json(['error' => 'Non connecte', 'redirect' => $response->getTargetUrl()], Response::HTTP_FORBIDDEN);
        }

        $user = $this->getLegacyAuthenticatedUser($legacyAuth, $userRepository);
        if (!$user instanceof User) {
            return $this->json(['error' => 'Utilisateur introuvable'], Response::HTTP_FORBIDDEN);
        }

        if ($user->getFavoriteDestinations()->contains($destination)) {
            $user->removeFavoriteDestination($destination);
            $action = 'removed';
        } else {
            $user->addFavoriteDestination($destination);
            $action = 'added';
        }

        $entityManager->flush();

        return $this->json([
            'success' => true,
            'action' => $action,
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
}
