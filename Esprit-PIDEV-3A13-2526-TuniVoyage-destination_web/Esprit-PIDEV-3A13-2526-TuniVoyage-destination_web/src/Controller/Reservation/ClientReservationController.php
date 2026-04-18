<?php

namespace App\Controller\Reservation;

use App\Entity\Destination;
use App\Entity\Reservation;
use App\Entity\User;
use App\Controller\Shared\LegacySessionControllerTrait;
use App\Form\ReservationType;
use App\Repository\DestinationRepository;
use App\Repository\UserRepository;
use App\Security\LegacySessionAuth;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/client/reservation')]
final class ClientReservationController extends AbstractController
{
    use LegacySessionControllerTrait;

    #[Route('/new', name: 'app_client_reservation_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        DestinationRepository $destinationRepository,
        UserRepository $userRepository,
        LegacySessionAuth $legacyAuth,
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
            $reservation->setUserId($user->getId());
            $reservation->setStatut('en_attente');
            $entityManager->persist($reservation);
            $entityManager->flush();
            $this->addFlash('success', 'Reservation enregistree avec succes.');

            return $this->redirectToRoute('app_client_my_reservations');
        }

        return $this->render('reservation/client/new.html.twig', [
            'form' => $form,
            'reservation' => $reservation,
            'selected_destination' => $selectedDestination,
            'destinations' => $destinations,
            'cancel_path' => 'app_client_destination_index',
        ]);
    }
}
