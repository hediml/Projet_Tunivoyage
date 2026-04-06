<?php

namespace App\Controller\Site;

use App\Repository\DestinationRepository;
use App\Repository\ReservationRepository;
use App\Repository\TypeDestinationRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function index(
        DestinationRepository $destinationRepository,
        ReservationRepository $reservationRepository,
        TypeDestinationRepository $typeDestinationRepository,
        UserRepository $userRepository
    ): Response {
        return $this->render('home/index.html.twig', [
            'destinations' => $destinationRepository->findVisibleForFront(3),
            'stats' => [
                'destinations' => $destinationRepository->countVisibleForFront(),
                'reservations' => $reservationRepository->count([]),
                'types' => $typeDestinationRepository->count([]),
                'users' => $userRepository->count([]),
            ],
        ]);
    }

    #[Route('/api/home-destinations', name: 'app_home_destinations_api', methods: ['GET'])]
    public function destinationsApi(DestinationRepository $destinationRepository): JsonResponse
    {
        $destinations = array_map(static function ($destination): array {
            $image = $destination->getImage();

            return [
                'id' => $destination->getId(),
                'nom' => $destination->getNom(),
                'region' => $destination->getRegion(),
                'ville' => $destination->getVille(),
                'difficulte' => $destination->getDifficulte(),
                'description' => $destination->getDescription(),
                'dateVoyage' => $destination->getDateVoyage()?->format('d/m/Y H:i') ?? 'A definir',
                'image' => $image,
            ];
        }, $destinationRepository->findVisibleForFront(8));

        return $this->json([
            'items' => $destinations,
        ]);
    }
}
