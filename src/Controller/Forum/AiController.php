<?php

namespace App\Controller\Forum;

use App\Service\AI\GroqAiService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/forum/ai')]
final class AiController extends AbstractController
{
    #[Route('/correct', name: 'app_forum_ai_correct', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function correct(
        Request $request,
        GroqAiService $groqService
    ): JsonResponse {
        $content = $request->request->get('content', '');

        if (empty($content) || mb_strlen($content) < 3) {
            return $this->json(['error' => 'Contenu trop court'], 400);
        }

        try {
            $result = $groqService->correctContent($content);
            return $this->json([
                'success' => true,
                'corrected' => $result['corrected'],
                'changes' => $result['changes']
            ]);
        } catch (\Exception $e) {
            return $this->json(['error' => 'Service temporairement indisponible'], 500);
        }
    }

    #[Route('/translate-chat', name: 'app_messages_translate', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function translateChat(
        Request $request,
        GroqAiService $groqService
    ): JsonResponse {
        $messages = $request->request->all('messages');
        $targetLang = $request->request->get('lang', 'fr');

        if (empty($messages)) {
            return $this->json(['error' => 'Aucun message à traduire'], 400);
        }

        try {
            $translated = $groqService->translateConversation($messages, $targetLang);
            return $this->json([
                'success' => true,
                'translations' => $translated
            ]);
        } catch (\Exception $e) {
            return $this->json(['error' => 'Erreur de traduction'], 500);
        }
    }
}
