<?php

namespace App\Controller\Reservation;

use App\Entity\Destination\Destination;
use App\Entity\Reservation\Reservation;
use App\Entity\Utilisateur\User;
use App\Controller\Shared\SessionControllerTrait;
use App\Form\Reservation\ReservationType;
use App\Repository\DestinationRepository;
use App\Repository\ReservationRepository;
use App\Repository\Utilisateur\UserRepository;
use App\Security\SessionAuth;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/client/reservation')]
final class ClientReservationController extends AbstractController
{
    use SessionControllerTrait;

    #[Route('/new', name: 'app_client_reservation_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        DestinationRepository $destinationRepository,
        ReservationRepository $reservationRepository,
        UserRepository $userRepository,
        SessionAuth $legacyAuth,
    ): Response {
        if ($response = $this->requireLegacyLogin($legacyAuth, $request)) {
            return $response;
        }

        $user = $this->getLegacyAuthenticatedUser($legacyAuth, $userRepository);
        if (!$user instanceof User) {
            return $this->redirect($legacyAuth->getLoginUrl($request->getRequestUri()));
        }

        $reservation = new Reservation();
        $reservation->setNomClient((string) $user->getUsername());
        $reservation->setEmail((string) $user->getEmail());
        $reservation->setUserId($user->getId());

        $selectedDestination = null;
        $destinationId = $request->query->getInt('destination');
        if ($destinationId > 0) {
            $selectedDestination = $destinationRepository->find($destinationId);
            if ($selectedDestination instanceof Destination && $selectedDestination->getStatut() !== 'Archive') {
                $reservation->setDestination($selectedDestination);
            } else {
                $selectedDestination = null;
            }
        }

        $destinations = $destinationRepository->findVisibleForFront(100);
        $form = $this->createForm(ReservationType::class, $reservation, [
            'show_status' => false,
            'destination_choices' => $destinations,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $destination = $reservation->getDestination();
            if ($destination && $reservationRepository->hasUserReservationForDestination($user->getId(), $destination->getId())) {
                $form->addError(new FormError('Vous avez deja une reservation pour cette destination.'));
            } else {
                $reservation->setUserId($user->getId());
                $reservation->setStatut('en_attente');
                $entityManager->persist($reservation);
                $entityManager->flush();
                $this->addFlash('success', 'Reservation enregistree avec succes.');

                return $this->redirectToRoute('app_client_my_reservations');
            }
        }

        return $this->render('reservation/client/new.html.twig', [
            'form' => $form,
            'reservation' => $reservation,
            'selected_destination' => $selectedDestination,
            'destinations' => $destinations,
            'cancel_path' => 'app_client_destination_index',
        ]);
    }

    #[Route('/calendar', name: 'app_client_reservation_calendar', methods: ['GET'])]
    public function calendar(
        Request $request,
        ReservationRepository $reservationRepository,
        DestinationRepository $destinationRepository,
        UserRepository $userRepository,
        SessionAuth $legacyAuth,
    ): Response
    {
        if ($response = $this->requireLegacyLogin($legacyAuth, $request)) {
            return $response;
        }

        $user = $this->getLegacyAuthenticatedUser($legacyAuth, $userRepository);
        if (!$user instanceof User) {
            return $this->redirect($legacyAuth->getLoginUrl($request->getRequestUri()));
        }

        $reservations = $reservationRepository->findCalendarEventsByUser($user->getId());
        
        $calendarEvents = [];
        foreach ($reservations as $reservation) {
            $reservationDate = $reservation['date'] ?? null;
            if ($reservationDate instanceof \DateTimeInterface) {
                $reservationDate = $reservationDate->format('Y-m-d');
            } elseif (is_string($reservationDate) && strlen($reservationDate) >= 10) {
                $reservationDate = substr($reservationDate, 0, 10);
            } else {
                $reservationDate = null;
            }

            if (null === $reservationDate) {
                continue;
            }

            $calendarEvents[] = [
                'id' => $reservation['id'] ?? null,
                'title' => $reservation['title'] ?? 'Réservation',
                'start' => $reservationDate,
                'end' => $reservationDate,
                'status' => $reservation['statut'] ?? 'inconnu',
                'participants' => $reservation['participants'] ?? 1,
                'destination' => $reservation['destination'] ?? 'Non spécifiée',
                'backgroundColor' => $this->getStatusColor($reservation['statut'] ?? 'inconnu'),
                'borderColor' => $this->getStatusColor($reservation['statut'] ?? 'inconnu'),
                'textColor' => '#ffffff',
                'type' => 'reservation'
            ];
        }

        $currentMonth = $request->query->getInt('month', (int) date('n'));
        $currentYear = $request->query->getInt('year', (int) date('Y'));

        $availableDestinations = $destinationRepository->findVisibleForMonth($currentYear, $currentMonth);

        foreach ($availableDestinations as $destination) {
            $destinationId = $destination->getId();
            if (null === $destinationId) {
                continue;
            }

            $dateVoyage = $destination->getDateVoyage();
            if (!$dateVoyage instanceof \DateTimeInterface) {
                continue;
            }

            $title = ($destination->getNom() ?: 'Destination') . ' disponible';
            $calendarEvents[] = [
                'id' => 'dest_' . $destinationId,
                'title' => $title,
                'start' => $dateVoyage->format('Y-m-d'),
                'end' => $dateVoyage->format('Y-m-d'),
                'status' => 'available',
                'destination' => $destination->getNom() ?: 'Destination',
                'participants' => null,
                'url' => $this->generateUrl('app_client_destination_show', ['id' => $destinationId]),
                'backgroundColor' => '#17a2b8',
                'borderColor' => '#138496',
                'textColor' => '#ffffff',
                'type' => 'available'
            ];
        }

        return $this->render('reservation/client/calendar.html.twig', [
            'events' => $calendarEvents,
            'currentMonth' => $request->query->get('month', date('n')),
            'currentYear' => $request->query->get('year', date('Y')),
            'today' => date('Y-m-d')
        ]);
    }

    private function getStatusColor(string $status): string
    {
        return match ($status) {
            'confirmee', 'validee' => '#28a745',    // Vert - Réservations validées
            'en_attente' => '#ffc107',   // Jaune - Réservations en attente
            'annulee' => '#dc3545',      // Rouge - Réservations annulées
            'refusee' => '#dc3545',      // Rouge - Réservations refusées
            'en_cours' => '#007bff',     // Bleu - Réservations en cours
            'available' => '#17a2b8',     // Bleu cyan - Destinations disponibles
            default => '#6c757d'          // Gris - Statut inconnu
        };
    }
}