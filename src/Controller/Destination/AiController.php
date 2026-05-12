<?php

namespace App\Controller\Destination;

use App\Entity\Destination\Destination;
use App\Repository\DestinationRepository;
use App\Repository\TypeDestinationRepository;
use App\Service\MlDestinationRecommendationService;
use App\Service\OpenAiTravelAssistantService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class AiController extends AbstractController
{
    #[Route('/ai/travel-match', name: 'app_ai_travel_match', methods: ['GET', 'POST'])]
    public function travelMatch(
        Request $request,
        DestinationRepository $destinationRepository,
        OpenAiTravelAssistantService $travelAssistantService
    ): Response {
        $preferences = [
            'ambiance' => trim((string) $request->request->get('ambiance', $request->query->get('ambiance', 'Relax'))),
            'budget' => trim((string) $request->request->get('budget', $request->query->get('budget', 'Moyen'))),
            'duree' => trim((string) $request->request->get('duree', $request->query->get('duree', '2-3 jours'))),
            'niveau' => trim((string) $request->request->get('niveau', $request->query->get('niveau', 'Modere'))),
            'compagnie' => trim((string) $request->request->get('compagnie', $request->query->get('compagnie', 'Entre amis'))),
        ];

        $recommendation = null;
        if ($request->isMethod('POST')) {
            $recommendation = $travelAssistantService->recommendDestination(
                $destinationRepository->findVisibleForFront(12),
                $preferences
            );
        }

        return $this->render('ai/travel_match.html.twig', [
            'preferences' => $preferences,
            'recommendation' => $recommendation,
            'is_ai_configured' => $travelAssistantService->isConfigured(),
        ]);
    }

    #[Route('/ai/ml-travel-match', name: 'app_ai_ml_travel_match', methods: ['GET', 'POST'])]
    public function mlTravelMatch(
        Request $request,
        DestinationRepository $destinationRepository,
        TypeDestinationRepository $typeDestinationRepository,
        MlDestinationRecommendationService $mlRecommendationService
    ): Response {
        $preferences = [
            'ambiance' => trim((string) $request->request->get('ambiance', $request->query->get('ambiance', 'Relax'))),
            'budget' => trim((string) $request->request->get('budget', $request->query->get('budget', 'Moyen'))),
            'duree' => trim((string) $request->request->get('duree', $request->query->get('duree', '2-3 jours'))),
            'difficulte' => trim((string) $request->request->get('difficulte', $request->query->get('difficulte', 'Moderee'))),
            'compagnie' => trim((string) $request->request->get('compagnie', $request->query->get('compagnie', 'Entre amis'))),
            'saison' => trim((string) $request->request->get('saison', $request->query->get('saison', 'Printemps'))),
            'region' => trim((string) $request->request->get('region', $request->query->get('region', 'Nord-Est'))),
            'type' => trim((string) $request->request->get('type', $request->query->get('type', ''))),
        ];

        $recommendation = null;
        if ($request->isMethod('POST')) {
            /** @var list<Destination> $destinations */
            $destinations = $destinationRepository->findVisibleForFront(50);
            $recommendation = $mlRecommendationService->recommend($destinations, $preferences);
        }

        return $this->render('ai/ml_travel_match.html.twig', [
            'preferences' => $preferences,
            'recommendation' => $recommendation,
            'ml_api_available' => $mlRecommendationService->isAvailable(),
            'regions' => Destination::REGIONS,
            'types' => $typeDestinationRepository->findBy([], ['nom' => 'ASC']),
        ]);
    }

    #[Route('/ai/chat-assistant', name: 'app_ai_chat_assistant', methods: ['GET'])]
    public function chatAssistant(OpenAiTravelAssistantService $travelAssistantService): Response
    {
        return $this->render('ai/chat_assistant.html.twig', [
            'is_ai_configured' => $travelAssistantService->isConfigured(),
        ]);
    }

    #[Route('/ai/chat-assistant/message', name: 'app_ai_chat_assistant_message', methods: ['POST'])]
    public function chatMessage(
        Request $request,
        DestinationRepository $destinationRepository,
        OpenAiTravelAssistantService $travelAssistantService
    ): JsonResponse {
        $message = trim((string) $request->request->get('message', ''));
        $historyJson = trim((string) $request->request->get('history', '[]'));
        
        $history = json_decode($historyJson, true);
        if (!is_array($history)) {
            $history = [];
        }

        if ('' === $message) {
            return $this->json(['reply' => 'Ecrivez votre question pour lancer la conversation.'], Response::HTTP_BAD_REQUEST);
        }

        $destinations = array_map(static fn ($destination) => [
            'id' => $destination->getId(),
            'nom' => $destination->getNom(),
            'region' => $destination->getRegion(),
            'ville' => $destination->getVille(),
            'difficulte' => $destination->getDifficulte(),
            'note' => $destination->getNote(),
            'duree' => $destination->getDuree(),
            'description' => mb_strtolower((string) $destination->getDescription()),
        ], $destinationRepository->findVisibleForFront(10));

        return $this->json($travelAssistantService->chat($message, [
            'destinations' => $destinations,
            'history' => $history,
        ]));
    }

    #[Route('/ai/generate-description', name: 'app_ai_generate_description', methods: ['POST'])]
    public function generateDescription(
        Request $request,
        OpenAiTravelAssistantService $travelAssistantService
    ): JsonResponse {
        $content = $request->getContent();
        $data = [];
        if (!empty($content)) {
            $data = json_decode((string) $content, true) ?? [];
        }

        $nom = trim((string) ($data['nom'] ?? ''));
        $region = trim((string) ($data['region'] ?? ''));
        $difficulte = trim((string) ($data['difficulte'] ?? ''));

        $result = $travelAssistantService->generateDescription($nom, $region, $difficulte);

        return $this->json($result);
    }
}
