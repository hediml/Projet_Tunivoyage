<?php

namespace App\Controller\Reservation;

<<<<<<< HEAD
use App\Entity\Destination\Destination;
use App\Entity\Reservation\Reservation;
use App\Form\ReservationType;
use App\Repository\DestinationRepository;
use App\Repository\ReservationRepository;
=======
use App\Controller\Shared\LegacySessionControllerTrait;
use App\Entity\Destination;
use App\Entity\Reservation;
use App\Form\ReservationType;
use App\Repository\DestinationRepository;
use App\Repository\ReservationRepository;
use App\Security\LegacySessionAuth;
>>>>>>> origin/HEDI_WEB1
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/reservation')]
final class ReservationController extends AbstractController
{
<<<<<<< HEAD
    #[Route('', name: 'app_reservation_index', methods: ['GET'])]
    public function index(Request $request, ReservationRepository $reservationRepository): Response
    {
        $search = trim((string) $request->query->get('search', ''));
        $statut = trim((string) $request->query->get('statut', ''));

        return $this->render('reservation/index.html.twig', [
=======
    use LegacySessionControllerTrait;

    #[Route('', name: 'app_reservation_index', methods: ['GET'])]
    public function index(Request $request, ReservationRepository $reservationRepository, LegacySessionAuth $legacyAuth): Response
    {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
            return $response;
        }

        $search = trim((string) $request->query->get('search', ''));
        $statut = trim((string) $request->query->get('statut', ''));

        return $this->render('reservation/admin/index.html.twig', [
>>>>>>> origin/HEDI_WEB1
            'reservations' => $reservationRepository->findFiltered($search ?: null, $statut ?: null),
            'filters' => ['search' => $search, 'statut' => $statut],
            'statuts' => Reservation::STATUTS,
        ]);
    }

    #[Route('/new', name: 'app_reservation_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
<<<<<<< HEAD
        DestinationRepository $destinationRepository
    ): Response {
=======
        DestinationRepository $destinationRepository,
        LegacySessionAuth $legacyAuth,
    ): Response
    {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
            return $response;
        }

>>>>>>> origin/HEDI_WEB1
        $reservation = new Reservation();
        $selectedDestination = null;
        $destinationId = $request->query->getInt('destination');
        if ($destinationId > 0) {
            $selectedDestination = $destinationRepository->find($destinationId);
            if ($selectedDestination instanceof Destination) {
                $reservation->setDestination($selectedDestination);
            }
        }
        $destinations = $destinationRepository->findBy([], ['nom' => 'ASC']);
        $form = $this->createForm(ReservationType::class, $reservation, [
            'destination_choices' => $destinations,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($reservation);
            $entityManager->flush();
            $this->addFlash('success', 'Reservation enregistree avec succes.');

            return $this->redirectToRoute('app_reservation_index');
        }

<<<<<<< HEAD
        return $this->render('reservation/new.html.twig', [
=======
        return $this->render('reservation/admin/new.html.twig', [
>>>>>>> origin/HEDI_WEB1
            'form' => $form,
            'reservation' => $reservation,
            'selected_destination' => $selectedDestination,
            'destinations' => $destinations,
            'cancel_path' => 'app_reservation_index',
        ]);
    }

    #[Route('/{id}', name: 'app_reservation_show', methods: ['GET'])]
<<<<<<< HEAD
    public function show(Reservation $reservation): Response
    {
        return $this->render('reservation/show.html.twig', [
=======
    public function show(Request $request, Reservation $reservation, LegacySessionAuth $legacyAuth): Response
    {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
            return $response;
        }

        return $this->render('reservation/admin/show.html.twig', [
>>>>>>> origin/HEDI_WEB1
            'reservation' => $reservation,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_reservation_edit', methods: ['GET', 'POST'])]
    public function edit(
        Request $request,
        Reservation $reservation,
        EntityManagerInterface $entityManager,
<<<<<<< HEAD
        DestinationRepository $destinationRepository
    ): Response {
=======
        DestinationRepository $destinationRepository,
        LegacySessionAuth $legacyAuth,
    ): Response {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
            return $response;
        }

>>>>>>> origin/HEDI_WEB1
        $form = $this->createForm(ReservationType::class, $reservation, [
            'destination_choices' => $destinationRepository->findBy([], ['nom' => 'ASC']),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'Reservation modifiee avec succes.');

            return $this->redirectToRoute('app_reservation_index');
        }

<<<<<<< HEAD
        return $this->render('reservation/edit.html.twig', [
=======
        return $this->render('reservation/admin/edit.html.twig', [
>>>>>>> origin/HEDI_WEB1
            'form' => $form,
            'reservation' => $reservation,
        ]);
    }

    #[Route('/{id}/status/{statut}', name: 'app_reservation_status', methods: ['POST'])]
    public function updateStatus(
        Request $request,
        Reservation $reservation,
        string $statut,
<<<<<<< HEAD
        EntityManagerInterface $entityManager
    ): Response {
        if (!$this->isCsrfTokenValid('status_reservation_' . $reservation->getId(), (string) $request->request->get('_token'))) {
            return $this->redirectToRoute('app_reservation_index');
        }

        $normalizedStatut = strtolower(trim($statut));
        if (in_array($normalizedStatut, ['acceptee', 'accepter', 'accepte', 'accepted', 'valider'], true)) {
            $normalizedStatut = 'validee';
        } elseif (in_array($normalizedStatut, ['en-attente', 'pending'], true)) {
            $normalizedStatut = 'en_attente';
        }

        if (!in_array($normalizedStatut, Reservation::STATUTS, true)) {
=======
        EntityManagerInterface $entityManager,
        LegacySessionAuth $legacyAuth,
    ): Response {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
            return $response;
        }

        if (!$this->isCsrfTokenValid('status_reservation', (string) $request->request->get('_token'))) {
            return $this->redirectToRoute('app_reservation_index');
        }

        if (!in_array($statut, Reservation::STATUTS, true)) {
>>>>>>> origin/HEDI_WEB1
            $this->addFlash('error', 'Statut de reservation invalide.');

            return $this->redirectToRoute('app_reservation_index');
        }

<<<<<<< HEAD
        $reservation->setStatut($normalizedStatut);
=======
        $reservation->setStatut($statut);
>>>>>>> origin/HEDI_WEB1
        $entityManager->flush();
        $this->addFlash('success', 'Statut de reservation mis a jour.');

        return $this->redirectToRoute('app_reservation_index');
    }

    #[Route('/{id}', name: 'app_reservation_delete', methods: ['POST'])]
    public function delete(
        Request $request,
        Reservation $reservation,
<<<<<<< HEAD
        EntityManagerInterface $entityManager
    ): Response {
        if ($this->isCsrfTokenValid('delete_reservation_' . $reservation->getId(), (string) $request->request->get('_token'))) {
=======
        EntityManagerInterface $entityManager,
        LegacySessionAuth $legacyAuth,
    ): Response {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
            return $response;
        }

        if ($this->isCsrfTokenValid('delete_reservation', (string) $request->request->get('_token'))) {
>>>>>>> origin/HEDI_WEB1
            $entityManager->remove($reservation);
            $entityManager->flush();
            $this->addFlash('success', 'Reservation supprimee avec succes.');
        }

        return $this->redirectToRoute('app_reservation_index');
    }
}
