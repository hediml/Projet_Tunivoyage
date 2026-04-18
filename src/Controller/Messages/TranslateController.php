<?php

namespace App\Controller\Messages;

use App\Service\AI\GroqAiService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/messages')]
final class TranslateController extends AbstractController
{
    #[Route('/translate-text', name: 'app_messages_translate_text', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function translate(Request $request, GroqAiService $groqService): JsonResponse
    {
        $payload = $this->extractPayload($request);
        $text = trim((string) ($payload['text'] ?? ''));
        $targetLang = trim((string) ($payload['lang'] ?? 'fr'));

        if ($text === '') {
            return $this->json([
                'success' => false,
                'error' => 'Texte vide.',
            ], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            return $this->json([
                'success' => true,
                'translated' => $groqService->translateText($text, $targetLang !== '' ? $targetLang : 'fr'),
            ]);
        } catch (\Throwable) {
            return $this->json([
                'success' => false,
                'error' => 'Erreur de traduction.',
            ], JsonResponse::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function extractPayload(Request $request): array
    {
        $content = trim((string) $request->getContent());
        if ($content !== '') {
            try {
                $decoded = json_decode($content, true, 512, \JSON_THROW_ON_ERROR);

                return is_array($decoded) ? $decoded : [];
            } catch (\JsonException) {
                // Fall back to form payload below.
            }
        }

        return $request->request->all();
    }
}
