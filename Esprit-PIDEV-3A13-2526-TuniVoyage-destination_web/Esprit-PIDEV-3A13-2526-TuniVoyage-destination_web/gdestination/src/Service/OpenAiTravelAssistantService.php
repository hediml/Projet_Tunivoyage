<?php

namespace App\Service;

use App\Entity\Destination;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class OpenAiTravelAssistantService
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
    ) {
    }

    public function isConfigured(): bool
    {
        return '' !== trim((string) $this->getApiKey());
    }

    /**
     * @param list<Destination> $destinations
     *
     * @return array{available: bool, message?: string, recommendation?: array<string, mixed>}
     */
    public function recommendDestination(array $destinations, array $preferences): array
    {
        if (!$this->isConfigured()) {
            return [
                'available' => false,
                'message' => 'Configurez OPENAI_API_KEY pour activer Travel Match AI.',
            ];
        }

        $payload = array_map(static function (Destination $destination): array {
            return [
                'id' => $destination->getId(),
                'nom' => $destination->getNom(),
                'region' => $destination->getRegion(),
                'ville' => $destination->getVille(),
                'difficulte' => $destination->getDifficulte(),
                'duree' => $destination->getDuree(),
                'description' => mb_substr((string) $destination->getDescription(), 0, 280),
                'note' => $destination->getNote(),
            ];
        }, array_slice($destinations, 0, 12));

        $prompt = sprintf(
            "Tu es un conseiller voyage pour TuniVoyage. En te basant uniquement sur les destinations JSON et les preferences JSON, retourne un objet JSON avec les cles destination_id, title, summary, why_it_matches et tips. Preferences: %s Destinations: %s",
            json_encode($preferences, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        );

        try {
            $response = $this->httpClient->request('POST', 'https://api.openai.com/v1/responses', [
                'headers' => [
                    'Authorization' => 'Bearer '.$this->getApiKey(),
                    'Content-Type' => 'application/json',
                ],
                'json' => [
                    'model' => $this->getModel(),
                    'input' => [[
                        'role' => 'system',
                        'content' => [[
                            'type' => 'input_text',
                            'text' => 'Reponds uniquement avec un JSON valide.',
                        ]],
                    ], [
                        'role' => 'user',
                        'content' => [[
                            'type' => 'input_text',
                            'text' => $prompt,
                        ]],
                    ]],
                ],
                'timeout' => 30,
            ])->toArray(false);

            $text = $response['output'][0]['content'][0]['text'] ?? null;
            if (!is_string($text)) {
                return [
                    'available' => false,
                    'message' => 'La reponse AI est indisponible pour le moment.',
                ];
            }

            $decoded = json_decode($text, true);
            if (!is_array($decoded)) {
                return [
                    'available' => false,
                    'message' => 'La recommandation AI n a pas pu etre interpretee.',
                ];
            }

            return [
                'available' => true,
                'recommendation' => $decoded,
            ];
        } catch (\Throwable) {
            return [
                'available' => false,
                'message' => 'Le service AI est momentanement indisponible.',
            ];
        }
    }

    public function chat(string $message, array $context = []): array
    {
        if (!$this->isConfigured()) {
            return [
                'available' => false,
                'reply' => 'Ajoutez OPENAI_API_KEY pour activer le chat assistant.',
            ];
        }

        $prompt = sprintf(
            "Tu es l assistant officiel de TuniVoyage. Reponds en francais avec un ton professionnel, utile et concis. Contexte destination: %s. Message client: %s",
            json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            $message
        );

        try {
            $response = $this->httpClient->request('POST', 'https://api.openai.com/v1/responses', [
                'headers' => [
                    'Authorization' => 'Bearer '.$this->getApiKey(),
                    'Content-Type' => 'application/json',
                ],
                'json' => [
                    'model' => $this->getModel(),
                    'input' => [[
                        'role' => 'user',
                        'content' => [[
                            'type' => 'input_text',
                            'text' => $prompt,
                        ]],
                    ]],
                ],
                'timeout' => 30,
            ])->toArray(false);

            $text = $response['output'][0]['content'][0]['text'] ?? null;

            return [
                'available' => is_string($text),
                'reply' => is_string($text) ? trim($text) : 'Le chat assistant n a pas repondu.',
            ];
        } catch (\Throwable) {
            return [
                'available' => false,
                'reply' => 'Le chat assistant est indisponible pour le moment.',
            ];
        }
    }

    private function getApiKey(): ?string
    {
        return getenv('OPENAI_API_KEY') ?: $_ENV['OPENAI_API_KEY'] ?? $_SERVER['OPENAI_API_KEY'] ?? null;
    }

    private function getModel(): string
    {
        $model = getenv('OPENAI_MODEL') ?: $_ENV['OPENAI_MODEL'] ?? $_SERVER['OPENAI_MODEL'] ?? null;

        return is_string($model) && '' !== trim($model) ? $model : 'gpt-4.1-mini';
    }
}
