<?php

namespace App\Service\AI;

use Symfony\Contracts\HttpClient\HttpClientInterface;

final class GeminiAiService
{
    private const API_BASE_URL = 'https://generativelanguage.googleapis.com/v1beta/models/';
    private const DEFAULT_MODEL = 'gemini-2.0-flash';
    private const DEFAULT_MAX_OUTPUT_TOKENS = 280;
    private const DEFAULT_TEMPERATURE = 0.25;
    private const DEFAULT_HISTORY_TURNS = 4;
    private const DEFAULT_IN_SCOPE_FALLBACK = 'Je peux vous aider uniquement sur la Tunisie.';
    private const DEFAULT_OUT_OF_SCOPE_FALLBACK = 'Je reponds uniquement aux sujets concernant la Tunisie.';

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly ?string $geminiApiKey,
        private readonly string $geminiModel = self::DEFAULT_MODEL,
        private readonly int $geminiAssistantMaxOutputTokens = self::DEFAULT_MAX_OUTPUT_TOKENS,
        private readonly float $geminiAssistantTemperature = self::DEFAULT_TEMPERATURE,
        private readonly int $geminiAssistantHistoryTurns = self::DEFAULT_HISTORY_TURNS,
    ) {
    }

    public function isConfigured(): bool
    {
        return trim((string) $this->geminiApiKey) !== '';
    }

    /**
     * @param array<int, array{role?: string, content?: string}> $history
     * @return array{reply: string, in_scope: bool}
     */
    public function composeTunisiaAssistantReply(
        string $message,
        ?string $username = null,
        array $history = [],
        ?string $fallbackInScopeReply = null,
        ?string $fallbackOutOfScopeReply = null,
    ): array {
        $normalizedMessage = trim($message);
        $fallbackInScopeReply = $this->sanitizeText(
            (string) ($fallbackInScopeReply ?? self::DEFAULT_IN_SCOPE_FALLBACK),
            560
        );
        $fallbackOutOfScopeReply = $this->sanitizeText(
            (string) ($fallbackOutOfScopeReply ?? self::DEFAULT_OUT_OF_SCOPE_FALLBACK),
            320
        );

        if ($normalizedMessage === '') {
            return [
                'reply' => $fallbackInScopeReply,
                'in_scope' => true,
            ];
        }

        if (!$this->isConfigured()) {
            return [
                'reply' => 'La cle Gemini n est pas configuree. Ajoutez GEMINI_API_KEY pour activer les reponses intelligentes de Tuni-Bot.',
                'in_scope' => true,
            ];
        }

        $historyMessages = $this->normalizeHistory($history);
        $safeUsername = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $username)) ?? '');
        $userPromptLines = [];

        if ($safeUsername !== '') {
            $userPromptLines[] = 'utilisateur: ' . $safeUsername;
        }

        $userPromptLines[] = 'message_utilisateur: ' . $this->sanitizeText($normalizedMessage, 520);
        $userPromptLines[] = 'Retourne strictement un JSON valide.';

        $contents = $historyMessages;
        $contents[] = [
            'role' => 'user',
            'parts' => [
                ['text' => implode("\n", $userPromptLines)],
            ],
        ];

        try {
            $rawReply = $this->callGemini($contents, $this->buildSystemInstruction());
            $parsed = $this->parseStructuredReply($rawReply);

            $inScope = $this->readBoolean($parsed['in_scope'] ?? null, true);
            $reply = $this->sanitizeText((string) ($parsed['reply'] ?? ''), 560);

            if ($reply === '') {
                $reply = $inScope ? $fallbackInScopeReply : $fallbackOutOfScopeReply;
            }

            return [
                'reply' => $reply,
                'in_scope' => $inScope,
            ];
        } catch (\Throwable) {
            return [
                'reply' => $fallbackInScopeReply,
                'in_scope' => true,
            ];
        }
    }

    private function buildSystemInstruction(): string
    {
        return implode("\n", [
            'Tu es Tuni-Bot pour TuniVoyage.',
            'Objectif:',
            '- Repondre uniquement aux sujets concernant la Tunisie.',
            '- Si la demande est hors Tunisie, ne pas repondre au fond: recentre sur la Tunisie.',
            '- Repondre en francais, en 2 a 4 phrases courtes.',
            '- Ne jamais inventer de faits; en cas de doute, dis-le brievement.',
            '- Sortie obligatoire: JSON strict, sans markdown ni texte autour.',
            'Format JSON strict:',
            '{"in_scope": true|false, "reply": "string"}',
        ]);
    }

    /**
     * @param array<int, array<string, mixed>> $contents
     */
    private function callGemini(array $contents, string $systemInstruction): string
    {
        if (!$this->isConfigured()) {
            throw new \RuntimeException('La cle API Gemini est manquante.');
        }

        $model = trim($this->geminiModel);
        if ($model === '') {
            $model = self::DEFAULT_MODEL;
        }

        $temperature = max(0.0, min(1.0, $this->geminiAssistantTemperature));
        $maxTokens = max(64, min(1024, $this->geminiAssistantMaxOutputTokens));

        $response = $this->httpClient->request(
            'POST',
            self::API_BASE_URL . rawurlencode($model) . ':generateContent?key=' . rawurlencode((string) $this->geminiApiKey),
            [
                'headers' => [
                    'Content-Type' => 'application/json',
                ],
                'json' => [
                    'systemInstruction' => [
                        'parts' => [
                            ['text' => $systemInstruction],
                        ],
                    ],
                    'contents' => $contents,
                    'generationConfig' => [
                        'temperature' => $temperature,
                        'maxOutputTokens' => $maxTokens,
                        'responseMimeType' => 'application/json',
                    ],
                ],
                'timeout' => 20,
            ]
        );

        $statusCode = $response->getStatusCode();
        $data = $response->toArray(false);

        if ($statusCode >= 400) {
            $message = trim((string) ($data['error']['message'] ?? 'Erreur API Gemini.'));
            throw new \RuntimeException($message !== '' ? $message : 'Erreur API Gemini.');
        }

        return $this->extractResponseText($data);
    }

    /**
     * @param array<string, mixed> $data
     */
    private function extractResponseText(array $data): string
    {
        foreach ((array) ($data['candidates'] ?? []) as $candidate) {
            if (!is_array($candidate)) {
                continue;
            }

            foreach ((array) ($candidate['content']['parts'] ?? []) as $part) {
                if (!is_array($part)) {
                    continue;
                }

                $text = trim((string) ($part['text'] ?? ''));
                if ($text !== '') {
                    return $text;
                }
            }
        }

        return '';
    }

    /**
     * @param array<int, array{role?: string, content?: string}> $history
     * @return array<int, array{role: string, parts: array<int, array{text: string}>}>
     */
    private function normalizeHistory(array $history): array
    {
        $limit = max(1, min(8, $this->geminiAssistantHistoryTurns * 2));
        $normalized = [];

        foreach (array_slice($history, -$limit) as $entry) {
            $content = $this->sanitizeText((string) ($entry['content'] ?? ''), 280);
            if ($content === '') {
                continue;
            }

            $role = strtolower(trim((string) ($entry['role'] ?? 'user')));
            $normalized[] = [
                'role' => in_array($role, ['assistant', 'bot'], true) ? 'model' : 'user',
                'parts' => [
                    ['text' => $content],
                ],
            ];
        }

        return $normalized;
    }

    /**
     * @return array<string, mixed>
     */
    private function parseStructuredReply(string $rawReply): array
    {
        $candidate = trim($rawReply);
        if ($candidate === '') {
            return [];
        }

        $candidate = $this->stripMarkdownFences($candidate);
        $decoded = json_decode($candidate, true);

        if (is_array($decoded)) {
            return $decoded;
        }

        $start = strpos($candidate, '{');
        $end = strrpos($candidate, '}');

        if ($start === false || $end === false || $end <= $start) {
            return [];
        }

        $jsonSlice = substr($candidate, $start, $end - $start + 1);
        $decodedSlice = json_decode($jsonSlice, true);

        return is_array($decodedSlice) ? $decodedSlice : [];
    }

    private function stripMarkdownFences(string $text): string
    {
        $trimmed = trim($text);

        if (preg_match('/^```(?:json)?\s*(.*?)\s*```$/is', $trimmed, $matches) === 1) {
            return trim((string) ($matches[1] ?? ''));
        }

        return $trimmed;
    }

    private function readBoolean(mixed $value, bool $default): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if (is_int($value) || is_float($value)) {
            return (float) $value !== 0.0;
        }

        if (is_string($value)) {
            $normalized = strtolower(trim($value));

            return match ($normalized) {
                'true', '1', 'yes', 'oui' => true,
                'false', '0', 'no', 'non' => false,
                default => $default,
            };
        }

        return $default;
    }

    private function sanitizeText(string $text, int $maxLength): string
    {
        $clean = trim(preg_replace('/\s+/u', ' ', strip_tags($text)) ?? '');
        if ($clean === '' || mb_strlen($clean) <= $maxLength) {
            return $clean;
        }

        return rtrim(mb_substr($clean, 0, max(1, $maxLength - 3))) . '...';
    }
}

