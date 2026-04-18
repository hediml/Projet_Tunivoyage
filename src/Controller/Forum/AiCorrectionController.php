<?php

namespace App\Controller\Forum;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\HttpClient\HttpClientInterface;

#[Route('/forum/ai')]
final class AiCorrectionController extends AbstractController
{
    public function __construct(
        private readonly HttpClientInterface $client
    ) {}

    #[Route('/correct', name: 'app_forum_ai_correct', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function correct(Request $request): JsonResponse
    {
        $content = trim((string) $request->request->get('content'));

        if (empty($content)) {
            return $this->json(['success' => false, 'error' => 'Le texte est vide.']);
        }

        $groqApiKey = $_ENV['GROQ_API_KEY'] ?? null;

        if (!$groqApiKey) {
            return $this->json(['success' => false, 'error' => 'Clé API Groq non configurée.']);
        }

        try {
            $response = $this->client->request('POST', 'https://api.groq.com/openai/v1/chat/completions', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $groqApiKey,
                    'Content-Type'  => 'application/json',
                ],
                'json' => [
                    'model' => 'llama-3.3-70b-versatile',
                    'messages' => [
                        [
                            'role' => 'system',
                            'content' => 'You are a multilingual spelling and grammar corrector.
Detect the language of the user\'s text automatically.
Correct spelling, grammar, and make the text more natural and fluid.
**VERY IMPORTANT**: Always reply in the SAME language as the user\'s original text.
Never translate to French unless the original text is in French.
Respond ONLY with the corrected text, no explanations, no quotes.'
                        ],
                        [
                            'role' => 'user',
                            'content' => $content
                        ]
                    ],
                    'temperature' => 0.2,
                    'max_tokens' => 600,
                ],
                'timeout' => 15,
            ]);

            $data = $response->toArray();
            $corrected = trim($data['choices'][0]['message']['content'] ?? $content);

            $hasChanges = strcasecmp($corrected, $content) !== 0;

            return $this->json([
                'success' => true,
                'corrected' => $corrected,
                'changes' => $hasChanges,
            ]);

        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'error' => 'Erreur de correction : ' . $e->getMessage()
            ]);
        }
    }
}
