<?php

namespace App\Controller\Reservation;

use App\Entity\Destination\Destination;
use App\Entity\Reservation\Reservation;
use App\Entity\Utilisateur\User;
use App\Form\ReservationType;
use App\Repository\DestinationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/client/reservation')]
final class ClientReservationController extends AbstractController
{
    #[Route('/new', name: 'app_client_reservation_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        DestinationRepository $destinationRepository
    ): Response {
        if ($this->isGranted('ROLE_ADMIN')) {
            $this->addFlash('error', 'Les administrateurs ne peuvent pas effectuer de reservations.');

            return $this->redirectToRoute('app_client_destination_index');
        }

        /** @var User $user */
        $user = $this->getUser();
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
            $reservation->setUserId($user->getId());
            $reservation->setStatut('en_attente');
            $entityManager->persist($reservation);
            $entityManager->flush();
            $this->addFlash('success', 'Reservation enregistree avec succes.');

            return $this->redirectToRoute('app_client_my_reservations');
        }

        return $this->render('reservation/new.html.twig', [
            'form' => $form,
            'reservation' => $reservation,
            'selected_destination' => $selectedDestination,
            'destinations' => $destinations,
            'cancel_path' => 'app_client_destination_index',
        ]);
    }
}
