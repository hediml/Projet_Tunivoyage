<?php

namespace App\Controller;

use App\Repository\DestinationRepository;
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
                $destinationRepository->findVisible(),
                $preferences
            );
        }

        return $this->render('ai/travel_match.html.twig', [
            'preferences' => $preferences,
            'recommendation' => $recommendation,
            'is_ai_configured' => $travelAssistantService->isConfigured(),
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
        if ('' === $message) {
            return $this->json(['reply' => 'Ecrivez votre question pour lancer la conversation.'], Response::HTTP_BAD_REQUEST);
        }

        $destinations = array_map(static fn ($destination) => [
            'nom' => $destination->getNom(),
            'region' => $destination->getRegion(),
            'ville' => $destination->getVille(),
            'difficulte' => $destination->getDifficulte(),
        ], array_slice($destinationRepository->findVisible(), 0, 10));

        $response = $travelAssistantService->chat($message, [
            'destinations' => $destinations,
        ]);

        return $this->json($response);
    }
}
