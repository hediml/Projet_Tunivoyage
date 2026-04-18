<?php

namespace App\Controller\Destination;

<<<<<<< HEAD
use App\Entity\Destination\Avis;
use App\Entity\Destination\Destination;
use App\Entity\Utilisateur\User;
use App\Form\AvisType;
use App\Form\ProfileType;
use App\Repository\AvisRepository;
use App\Repository\DestinationRepository;
use App\Repository\ReservationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
=======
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
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
>>>>>>> origin/HEDI_WEB1
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ClientController extends AbstractController
{
<<<<<<< HEAD
=======
    use LegacySessionControllerTrait;

>>>>>>> origin/HEDI_WEB1
    #[Route('/destinations', name: 'app_client_destination_index', methods: ['GET'])]
    public function destinations(
        Request $request,
        DestinationRepository $destinationRepository,
        \App\Repository\TypeDestinationRepository $typeDestinationRepository
<<<<<<< HEAD
    ): Response {
=======
    ): Response
    {
>>>>>>> origin/HEDI_WEB1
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
<<<<<<< HEAD
            return $this->render('client/_destination_results.html.twig', [
                'destinations' => $destinations,
                'favorite_ids' => $this->getFavoriteDestinationIds(),
            ]);
        }

        return $this->render('client/destination_index.html.twig', [
            'destinations' => $destinations,
            'favorite_ids' => $this->getFavoriteDestinationIds(),
=======
            return $this->render('destination/client/_results.html.twig', [
                'destinations' => $destinations,
            ]);
        }

        return $this->render('destination/client/index.html.twig', [
            'destinations' => $destinations,
>>>>>>> origin/HEDI_WEB1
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
<<<<<<< HEAD
        ReservationRepository $reservationRepository,
        EntityManagerInterface $entityManager
    ): Response {
=======
        UserRepository $userRepository,
        LegacySessionAuth $legacyAuth,
        EntityManagerInterface $entityManager
    ): Response
    {
>>>>>>> origin/HEDI_WEB1
        if ($destination->getStatut() === 'Archive') {
            throw $this->createNotFoundException();
        }

<<<<<<< HEAD
        /** @var User|null $user */
        $user = $this->getUser();
        $canReview = false;
        $avis = null;
        $isFavorite = false;
=======
        $user = $this->getLegacyAuthenticatedUser($legacyAuth, $userRepository);
        $canReview = false;
        $avis = null;
>>>>>>> origin/HEDI_WEB1

        if ($user instanceof User) {
            $canReview = true;
            $avis = $avisRepository->findOneByDestinationAndUser($destination, $user) ?? new Avis();
            $avis->setDestination($destination);
            $avis->setUser($user);
<<<<<<< HEAD
            $isFavorite = $user->hasFavoriteDestination($destination);
=======
>>>>>>> origin/HEDI_WEB1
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

<<<<<<< HEAD
        return $this->render('client/destination_show.html.twig', [
=======
        return $this->render('destination/client/show.html.twig', [
>>>>>>> origin/HEDI_WEB1
            'destination' => $destination,
            'avis_list' => $avisRepository->findByDestination($destination),
            'avis_form' => $form,
            'can_review' => $canReview,
<<<<<<< HEAD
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
=======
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
>>>>>>> origin/HEDI_WEB1
        ]);
    }

    #[Route('/profil', name: 'app_client_profile', methods: ['GET', 'POST'])]
<<<<<<< HEAD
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
            'form' => $form,
            'reservations' => $reservations,
            'avis' => $avis,
            'stats' => [
                'reservations' => count($reservations),
                'avis' => count($avis),
                'average_given' => $averageGiven,
            ],
        ]);
=======
    public function profile(LegacySessionAuth $legacyAuth): Response
    {
        return $this->redirect($legacyAuth->getProfileUrl());
>>>>>>> origin/HEDI_WEB1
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

<<<<<<< HEAD
        return $this->render('client/calendar.html.twig', [
=======
        return $this->render('destination/client/calendar.html.twig', [
>>>>>>> origin/HEDI_WEB1
            'current' => $current,
            'prev' => $prev,
            'next' => $next,
            'calendar_days' => $calendarDays,
            'destinations' => $destinations,
        ]);
    }
<<<<<<< HEAD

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
=======
>>>>>>> origin/HEDI_WEB1
}
