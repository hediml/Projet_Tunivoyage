<?php

namespace App\Service\Forum;

use Symfony\Contracts\HttpClient\HttpClientInterface;

final class MlContentModerationService
{
    private string $localApiUrl;
    private bool $enabled;

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        ?string $localApiUrl = null,
        ?bool $enabled = null,
    ) {
        $this->localApiUrl = rtrim($localApiUrl ?? $this->readEnv('FORUM_ML_API_URL', 'http://127.0.0.1:5001'), '/');
        $this->enabled = $enabled ?? filter_var($this->readEnv('FORUM_ML_MODERATION_ENABLED', '0'), FILTER_VALIDATE_BOOL);
    }

    /**
     * Moderate content using the ML bad-word detector API.
     *
     * @return array{label: string, score: float, action: string, detected_words: array<int, array{word: string, action: string}>}|null
     */
    public function moderate(string $content): ?array
    {
        $content = trim($content);
        if (!$this->enabled || $content === '') {
            return null;
        }

        try {
            return $this->callPredict($content);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @return array{label: string, score: float, action: string, detected_words: array<int, array{word: string, action: string}>}|null
     */
    private function callPredict(string $content): ?array
    {
        $response = $this->httpClient->request('POST', $this->localApiUrl . '/predict', [
            'json' => ['text' => $content],
            'timeout' => 10,
        ]);

        if ($response->getStatusCode() >= 400) {
            return null;
        }

        $data = $response->toArray(false);

        $label = strtolower(trim((string) ($data['label'] ?? 'clean')));
        $score = max(0.0, min(1.0, (float) ($data['score'] ?? 0.0)));
        $action = $this->normalizeAction((string) ($data['action'] ?? 'allow'));

        $detectedWords = [];
        foreach ((array) ($data['detected_words'] ?? []) as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $word = trim((string) ($entry['word'] ?? ''));
            if ($word === '') {
                continue;
            }
            $detectedWords[] = [
                'word' => $word,
                'action' => $this->normalizeAction((string) ($entry['action'] ?? 'replace')),
            ];
        }

        return [
            'label' => $label !== '' ? $label : 'clean',
            'score' => $score,
            'action' => $action,
            'detected_words' => $detectedWords,
        ];
    }

    private function normalizeAction(string $action): string
    {
        $action = strtolower(trim($action));

        return in_array($action, ['allow', 'replace', 'moderate', 'block'], true) ? $action : 'allow';
    }

    private function readEnv(string $name, string $default): string
    {
        $value = $_ENV[$name] ?? $_SERVER[$name] ?? getenv($name);

        return is_string($value) && trim($value) !== '' ? trim($value) : $default;
    }
}
