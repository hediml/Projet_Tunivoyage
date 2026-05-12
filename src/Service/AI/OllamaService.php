<?php

declare(strict_types=1);

namespace App\Service\AI;

use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class OllamaService
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly string $baseUrl = 'http://127.0.0.1:11434',
        private readonly string $defaultModel = 'phi3:mini',
    ) {}

    public function isReachable(): bool
    {
        try {
            $response = $this->httpClient->request('GET', rtrim($this->baseUrl, '/') . '/api/tags', [
                'timeout' => 2,
            ]);
            return $response->getStatusCode() >= 200 && $response->getStatusCode() < 300;
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * @return array{content: string, model: string}
     */
    public function chat(string $userMessage, string $systemPrompt = '', ?string $model = null, float $temperature = 0.2): array
    {
        $selectedModel = trim((string) ($model ?: $this->defaultModel));
        if ($selectedModel === '') {
            $selectedModel = 'phi3:mini';
        }

        $messages = [];
        if (trim($systemPrompt) !== '') {
            $messages[] = ['role' => 'system', 'content' => $systemPrompt];
        }
        $messages[] = ['role' => 'user', 'content' => $userMessage];

        try {
            $response = $this->httpClient->request('POST', rtrim($this->baseUrl, '/') . '/api/chat', [
                'json' => [
                    'model' => $selectedModel,
                    'messages' => $messages,
                    'stream' => false,
                    'options' => [
                        'temperature' => $temperature,
                    ],
                ],
                'timeout' => 120,
            ]);

            $data = $response->toArray(false);
        } catch (TransportExceptionInterface $e) {
            throw new \RuntimeException('Ollama unreachable: ' . $e->getMessage(), 0, $e);
        }

        $content = (string) (($data['message']['content'] ?? '') ?: '');

        return [
            'content' => $content,
            'model' => (string) (($data['model'] ?? '') ?: $selectedModel),
        ];
    }
}

