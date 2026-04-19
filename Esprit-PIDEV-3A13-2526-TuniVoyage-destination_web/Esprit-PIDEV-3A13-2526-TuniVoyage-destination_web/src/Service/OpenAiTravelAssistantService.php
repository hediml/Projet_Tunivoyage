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
        return $this->isOllamaConfigured() || '' !== trim((string) $this->getApiKey());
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
                'message' => 'Configurez OLLAMA_BASE_URL ou OPENAI_API_KEY pour activer Travel Match AI.',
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
            'Tu es un conseiller voyage pour TuniVoyage. En te basant uniquement sur les destinations JSON et les preferences JSON, retourne un objet JSON avec les cles destination_id, title, summary, why_it_matches et tips. Preferences: %s Destinations: %s',
            json_encode($preferences, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        );

        try {
            $response = $this->sendRequest([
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
            ]);

            $text = $this->extractText($response);
            if (!is_string($text)) {
                return [
                    'available' => false,
                    'message' => $this->extractErrorMessage($response) ?? 'La reponse AI est indisponible pour le moment.',
                ];
            }

            $decoded = json_decode($text, true);
            if (!is_array($decoded)) {
                return $this->buildFallbackRecommendation($destinations, $preferences, 'La recommandation AI n a pas pu etre interpretee.');
            }

            return [
                'available' => true,
                'recommendation' => $decoded,
            ];
        } catch (\Throwable $exception) {
            return $this->buildFallbackRecommendation($destinations, $preferences, $exception->getMessage());
        }
    }

    public function chat(string $message, array $context = []): array
    {
        if (!$this->isConfigured()) {
            return [
                'available' => false,
                'reply' => 'Ajoutez OLLAMA_BASE_URL ou OPENAI_API_KEY pour activer le chat assistant.',
            ];
        }

        $prompt = sprintf(
            'Tu es l assistant officiel de TuniVoyage. Reponds en francais avec un ton professionnel, utile et concis. Contexte destination: %s. Message client: %s',
            json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            $message
        );

        try {
            $response = $this->sendRequest([
                'model' => $this->getModel(),
                'input' => [[
                    'role' => 'user',
                    'content' => [[
                        'type' => 'input_text',
                        'text' => $prompt,
                    ]],
                ]],
            ]);

            $text = $this->extractText($response);

            return [
                'available' => is_string($text),
                'reply' => is_string($text) ? trim($text) : ($this->extractErrorMessage($response) ?? 'Le chat assistant n a pas repondu.'),
            ];
        } catch (\Throwable $exception) {
            return [
                'available' => true,
                'reply' => $this->buildFallbackChatReply($message, $context, $exception->getMessage()),
            ];
        }
    }

    private function getApiKey(): ?string
    {
        return getenv('OPENAI_API_KEY') ?: $_ENV['OPENAI_API_KEY'] ?? $_SERVER['OPENAI_API_KEY'] ?? null;
    }

    private function getOllamaBaseUrl(): ?string
    {
        $baseUrl = getenv('OLLAMA_BASE_URL') ?: $_ENV['OLLAMA_BASE_URL'] ?? $_SERVER['OLLAMA_BASE_URL'] ?? null;

        return is_string($baseUrl) && '' !== trim($baseUrl) ? rtrim(trim($baseUrl), '/') : null;
    }

    private function isOllamaConfigured(): bool
    {
        return null !== $this->getOllamaBaseUrl();
    }

    private function getModel(): string
    {
        if ($this->isOllamaConfigured()) {
            $model = getenv('OLLAMA_MODEL') ?: $_ENV['OLLAMA_MODEL'] ?? $_SERVER['OLLAMA_MODEL'] ?? null;

            return is_string($model) && '' !== trim($model) ? trim($model) : 'llama3.2';
        }

        $model = getenv('OPENAI_MODEL') ?: $_ENV['OPENAI_MODEL'] ?? $_SERVER['OPENAI_MODEL'] ?? null;

        return is_string($model) && '' !== trim($model) ? $model : 'gpt-4.1-mini';
    }

    private function extractText(array $response): ?string
    {
        if (isset($response['response']) && is_string($response['response']) && '' !== trim($response['response'])) {
            return trim($response['response']);
        }

        if (isset($response['output_text']) && is_string($response['output_text']) && '' !== trim($response['output_text'])) {
            return trim($response['output_text']);
        }

        $chunks = [];
        foreach (($response['output'] ?? []) as $outputItem) {
            if (!is_array($outputItem)) {
                continue;
            }

            foreach (($outputItem['content'] ?? []) as $contentItem) {
                if (!is_array($contentItem)) {
                    continue;
                }

                $text = $contentItem['text'] ?? $contentItem['output_text'] ?? null;
                if (is_string($text) && '' !== trim($text)) {
                    $chunks[] = trim($text);
                }
            }
        }

        if ([] === $chunks) {
            return null;
        }

        return trim(implode("\n", $chunks));
    }

    private function extractErrorMessage(array $response): ?string
    {
        $message = $response['error']['message'] ?? null;

        return is_string($message) && '' !== trim($message) ? trim($message) : null;
    }

    private function sendRequest(array $payload): array
    {
        if ($this->isOllamaConfigured()) {
            return $this->sendOllamaRequest($payload);
        }

        $proxyKeys = ['HTTP_PROXY', 'HTTPS_PROXY', 'ALL_PROXY', 'http_proxy', 'https_proxy', 'all_proxy'];
        $previousValues = [];

        foreach ($proxyKeys as $key) {
            $value = getenv($key);
            $previousValues[$key] = false === $value ? null : $value;
            putenv($key);
        }

        try {
            return $this->httpClient->request('POST', 'https://api.openai.com/v1/responses', [
                'headers' => [
                    'Authorization' => 'Bearer '.$this->getApiKey(),
                    'Content-Type' => 'application/json',
                ],
                'json' => $payload,
                'timeout' => 30,
            ])->toArray(false);
        } finally {
            foreach ($previousValues as $key => $value) {
                if (null === $value) {
                    putenv($key);
                } else {
                    putenv(sprintf('%s=%s', $key, $value));
                }
            }
        }
    }

    private function sendOllamaRequest(array $payload): array
    {
        $baseUrl = $this->getOllamaBaseUrl();
        if (null === $baseUrl) {
            return ['error' => ['message' => 'OLLAMA_BASE_URL est manquant.']];
        }

        $prompt = $this->payloadToPrompt($payload);

        return $this->httpClient->request('POST', $baseUrl.'/api/generate', [
            'json' => [
                'model' => $this->getModel(),
                'prompt' => $prompt,
                'stream' => false,
            ],
            'timeout' => 12,
        ])->toArray(false);
    }

    private function payloadToPrompt(array $payload): string
    {
        $chunks = [];

        foreach (($payload['input'] ?? []) as $message) {
            if (!is_array($message)) {
                continue;
            }

            $role = strtoupper((string) ($message['role'] ?? 'USER'));
            $parts = [];

            foreach (($message['content'] ?? []) as $contentItem) {
                if (!is_array($contentItem)) {
                    continue;
                }

                $text = $contentItem['text'] ?? $contentItem['output_text'] ?? null;
                if (is_string($text) && '' !== trim($text)) {
                    $parts[] = trim($text);
                }
            }

            if ([] !== $parts) {
                $chunks[] = $role.":\n".implode("\n", $parts);
            }
        }

        return implode("\n\n", $chunks);
    }

    /**
     * @param list<Destination> $destinations
     *
     * @return array{available: bool, message: string, recommendation: array<string, mixed>}
     */
    private function buildFallbackRecommendation(array $destinations, array $preferences, ?string $reason = null): array
    {
        $selected = $this->selectDestinationByPreferences($destinations, $preferences);

        if (null === $selected) {
            return [
                'available' => false,
                'message' => 'Aucune destination disponible pour generer une recommandation pour le moment.',
                'recommendation' => [],
            ];
        }

        $summary = sprintf(
            '%s a %s est une bonne option pour un voyage %s avec une difficulte %s.',
            $selected->getNom() ?? 'Cette destination',
            $selected->getVille() ?? ($selected->getRegion() ?? 'en Tunisie'),
            mb_strtolower((string) ($preferences['duree'] ?? $selected->getDuree() ?? 'court')),
            mb_strtolower((string) ($selected->getDifficulte() ?? 'moderee'))
        );

        $why = sprintf(
            'Cette suggestion correspond a une ambiance %s et a un niveau %s, tout en restant cohérente avec la duree demandee.',
            mb_strtolower((string) ($preferences['ambiance'] ?? 'equilibree')),
            mb_strtolower((string) ($preferences['niveau'] ?? 'modere'))
        );

        $tips = sprintf(
            'Consultez la fiche de %s pour verifier la date de voyage, la region et lancer la reservation.',
            $selected->getNom() ?? 'la destination'
        );

        if (is_string($reason) && '' !== trim($reason)) {
            $tips .= ' Mode local intelligent active.';
        }

        return [
            'available' => true,
            'message' => 'Mode local intelligent active.',
            'recommendation' => [
                'destination_id' => $selected->getId(),
                'title' => $selected->getNom() ?? 'Suggestion TuniVoyage',
                'summary' => $summary,
                'why_it_matches' => $why,
                'tips' => $tips,
            ],
        ];
    }

    private function buildFallbackChatReply(string $message, array $context = [], ?string $reason = null): string
    {
        $normalized = mb_strtolower(trim($message));
        $destinations = $context['destinations'] ?? [];

        if (!is_array($destinations) || [] === $destinations) {
            return 'Le mode local est actif. Je vous conseille de consulter la liste des destinations puis de filtrer par duree, difficulte et region pour trouver la meilleure option.';
        }

        $preferenceHints = [
            'duree' => str_contains($normalized, '2 jour') || str_contains($normalized, 'deux jour') ? '2-3 jours' : null,
            'niveau' => str_contains($normalized, 'facile') ? 'Facile' : (str_contains($normalized, 'sport') || str_contains($normalized, 'difficile') ? 'Sportif' : 'Modere'),
            'ambiance' => str_contains($normalized, 'calme') || str_contains($normalized, 'relax') ? 'Relax' : (str_contains($normalized, 'aventure') ? 'Aventure' : 'Nature'),
        ];

        $best = $this->selectArrayDestinationByPreferences($destinations, $preferenceHints);
        if (null === $best) {
            return 'Le mode local est actif. Je n ai pas trouve de suggestion precise, mais vous pouvez essayer une destination avec une difficulte moderee et une duree de 2 a 3 jours.';
        }

        $reply = sprintf(
            'Je vous recommande %s a %s. C est une option adaptee pour %s avec une difficulte %s. Vous pouvez ouvrir sa fiche pour voir les details et reserver.',
            $best['nom'] ?? 'cette destination',
            $best['ville'] ?? ($best['region'] ?? 'en Tunisie'),
            $preferenceHints['duree'] ? 'un sejour de '.$preferenceHints['duree'] : 'votre demande',
            mb_strtolower((string) ($best['difficulte'] ?? 'moderee'))
        );

        if (is_string($reason) && '' !== trim($reason)) {
            $reply .= ' Le mode local intelligent a pris le relais pour garder le chat fonctionnel.';
        }

        return $reply;
    }

    /**
     * @param list<Destination> $destinations
     */
    private function selectDestinationByPreferences(array $destinations, array $preferences): ?Destination
    {
        if ([] === $destinations) {
            return null;
        }

        $scored = [];
        foreach ($destinations as $destination) {
            $score = 0;
            $difficulty = mb_strtolower((string) $destination->getDifficulte());
            $duration = mb_strtolower((string) $destination->getDuree());
            $description = mb_strtolower((string) $destination->getDescription());
            $preferenceLevel = mb_strtolower((string) ($preferences['niveau'] ?? ''));
            $preferenceDuration = mb_strtolower((string) ($preferences['duree'] ?? ''));
            $ambiance = mb_strtolower((string) ($preferences['ambiance'] ?? ''));

            if (str_contains($preferenceLevel, 'facile') && str_contains($difficulty, 'facile')) {
                $score += 3;
            } elseif ((str_contains($preferenceLevel, 'sport') || str_contains($preferenceLevel, 'difficile')) && str_contains($difficulty, 'difficile')) {
                $score += 3;
            } elseif (str_contains($difficulty, 'mod')) {
                $score += 2;
            }

            if ('' !== $preferenceDuration && '' !== $duration && str_contains($duration, mb_substr($preferenceDuration, 0, 1))) {
                $score += 2;
            }

            if (str_contains($ambiance, 'relax') && (str_contains($description, 'plage') || str_contains($description, 'calme'))) {
                $score += 2;
            } elseif (str_contains($ambiance, 'nature') && (str_contains($description, 'nature') || str_contains($description, 'randon'))) {
                $score += 2;
            } elseif (str_contains($ambiance, 'aventure') && (str_contains($description, 'aventure') || str_contains($difficulty, 'difficile'))) {
                $score += 2;
            }

            $score += (int) round((float) ($destination->getNote() ?? 0));
            $scored[] = ['score' => $score, 'destination' => $destination];
        }

        usort($scored, static fn (array $a, array $b): int => $b['score'] <=> $a['score']);

        return $scored[0]['destination'] ?? $destinations[0];
    }

    /**
     * @param array<int, array<string, mixed>> $destinations
     */
    private function selectArrayDestinationByPreferences(array $destinations, array $preferences): ?array
    {
        if ([] === $destinations) {
            return null;
        }

        $scored = [];
        foreach ($destinations as $destination) {
            if (!is_array($destination)) {
                continue;
            }

            $score = 0;
            $difficulty = mb_strtolower((string) ($destination['difficulte'] ?? ''));
            $name = mb_strtolower((string) ($destination['nom'] ?? ''));
            $region = mb_strtolower((string) ($destination['region'] ?? ''));
            $level = mb_strtolower((string) ($preferences['niveau'] ?? ''));
            $ambiance = mb_strtolower((string) ($preferences['ambiance'] ?? ''));

            if (str_contains($level, 'facile') && str_contains($difficulty, 'facile')) {
                $score += 3;
            } elseif ((str_contains($level, 'sport') || str_contains($level, 'difficile')) && str_contains($difficulty, 'difficile')) {
                $score += 3;
            } else {
                $score += 1;
            }

            if (str_contains($ambiance, 'nature') && (str_contains($name, 'jebel') || str_contains($region, 'nord') || str_contains($region, 'sud'))) {
                $score += 2;
            }

            $scored[] = ['score' => $score, 'destination' => $destination];
        }

        usort($scored, static fn (array $a, array $b): int => $b['score'] <=> $a['score']);

        return $scored[0]['destination'] ?? $destinations[0];
    }
}
