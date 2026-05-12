<?php

declare(strict_types=1);

namespace App\Service\AI;

use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;

/**
 * LocalAiService
 * ==============
 * Calls the Python FastAPI microservice running on http://127.0.0.1:8001.
 *
 * Register in services.yaml:
 *   App\Service\Ai\LocalAiService:
 *     arguments:
 *       $baseUrl: '%env(LOCAL_AI_URL)%'
 *
 * In .env:
 *   LOCAL_AI_URL=http://127.0.0.1:8001
 */
class LocalAiService
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly string $baseUrl = 'http://127.0.0.1:8001',
        private readonly ?string $defaultModel = null,
    ) {}

    // -------------------------------------------------------------------------
    // Chat
    // -------------------------------------------------------------------------

    /**
     * Send a message to the local Ollama model and return the text reply.
     *
     * @param string      $message      The user message
     * @param string|null $systemPrompt Optional system instruction
     * @param float       $temperature  0.0 – 2.0 (default 0.3)
    * @param string|null $model        Optional Ollama model override
     *
     * @return array{response: string, model: string, duration_ms: int}
     *
     * @throws \RuntimeException When the service is unreachable or returns an error
     */
    public function chat(
        string $message,
        ?string $systemPrompt = null,
        float $temperature = 0.3,
        ?string $model = null,
    ): array {
        $payload = [
            'message'     => $message,
            'temperature' => $temperature,
        ];
        if ($systemPrompt !== null) {
            $payload['system_prompt'] = $systemPrompt;
        }
        $selectedModel = trim((string) ($model ?? $this->defaultModel));
        if ($selectedModel !== '') {
            $payload['model'] = $selectedModel;
        }

        try {
            $response = $this->httpClient->request('POST', $this->baseUrl . '/chat', [
                'json'    => $payload,
                'timeout' => 120,
            ]);
            return $response->toArray();
        } catch (TransportExceptionInterface $e) {
            throw new \RuntimeException('AI service unreachable: ' . $e->getMessage(), 0, $e);
        }
    }

    // -------------------------------------------------------------------------
    // Face – verify two images (multipart upload)
    // -------------------------------------------------------------------------

    /**
     * Compare two face images and return a resemblance score (0-100).
     *
     * @param string $image1Path Absolute path to the reference (stored) face image
     * @param string $image2Path Absolute path to the live face image
     *
     * @return array{verified: bool, resemblance: float, distance: float, threshold: float, model: string}
     *
     * @throws \RuntimeException
     * @throws \InvalidArgumentException When a file is not found
     */
    public function faceVerify(string $image1Path, string $image2Path): array
    {
        foreach ([$image1Path, $image2Path] as $path) {
            if (!file_exists($path)) {
                throw new \InvalidArgumentException("Face image not found: $path");
            }
        }

        try {
            $response = $this->httpClient->request('POST', $this->baseUrl . '/face/verify', [
                'headers' => ['Content-Type' => 'multipart/form-data'],
                'body'    => [
                    'image1' => fopen($image1Path, 'rb'),
                    'image2' => fopen($image2Path, 'rb'),
                ],
                'timeout' => 60,
            ]);
            return $response->toArray();
        } catch (TransportExceptionInterface $e) {
            throw new \RuntimeException('Face verification service unreachable: ' . $e->getMessage(), 0, $e);
        }
    }

    // -------------------------------------------------------------------------
    // Face – verify via base64 JSON (preferred when images are already in memory)
    // -------------------------------------------------------------------------

    /**
     * Compare two base64-encoded face images.
     *
     * @param string $base64Image1 Base64 string (with or without data-URI prefix)
     * @param string $base64Image2 Base64 string (with or without data-URI prefix)
     *
     * @return array{verified: bool, resemblance: float, distance: float, threshold: float, model: string}
     */
    public function faceVerifyBase64(string $base64Image1, string $base64Image2): array
    {
        try {
            $response = $this->httpClient->request('POST', $this->baseUrl . '/face/verify-b64', [
                'json' => [
                    'image1_b64' => $base64Image1,
                    'image2_b64' => $base64Image2,
                ],
                'timeout' => 60,
            ]);
            return $response->toArray();
        } catch (TransportExceptionInterface $e) {
            throw new \RuntimeException('Face verification service unreachable: ' . $e->getMessage(), 0, $e);
        }
    }

    // -------------------------------------------------------------------------
    // Face – extract embedding from a single image
    // -------------------------------------------------------------------------

    /**
     * Extract a face embedding vector from an uploaded image.
     * Store the returned embedding in the User entity for future comparisons.
     *
     * @param string $imagePath Absolute path to the face image
     *
     * @return array{embedding: float[], model: string}
     */
    public function faceEmbedding(string $imagePath): array
    {
        if (!file_exists($imagePath)) {
            throw new \InvalidArgumentException("Image not found: $imagePath");
        }

        try {
            $response = $this->httpClient->request('POST', $this->baseUrl . '/face/embedding', [
                'headers' => ['Content-Type' => 'multipart/form-data'],
                'body'    => ['image' => fopen($imagePath, 'rb')],
                'timeout' => 60,
            ]);
            return $response->toArray();
        } catch (TransportExceptionInterface $e) {
            throw new \RuntimeException('Face embedding service unreachable: ' . $e->getMessage(), 0, $e);
        }
    }

    // -------------------------------------------------------------------------
    // Health check
    // -------------------------------------------------------------------------

    /**
     * Returns true if the Python microservice is running and Ollama is reachable.
     */
    public function isHealthy(): bool
    {
        try {
            $response = $this->httpClient->request('GET', $this->baseUrl . '/health', ['timeout' => 5]);
            $data = $response->toArray();
            return ($data['status'] ?? '') === 'ok';
        } catch (\Throwable) {
            return false;
        }
    }

    public function getDefaultModel(): ?string
    {
        $model = trim((string) $this->defaultModel);

        return $model !== '' ? $model : null;
    }
}
