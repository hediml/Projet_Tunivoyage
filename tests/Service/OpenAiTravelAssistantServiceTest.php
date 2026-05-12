<?php

namespace App\Tests\Service;

use App\Entity\Destination\Destination;
use App\Service\OpenAiTravelAssistantService;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;

final class OpenAiTravelAssistantServiceTest extends TestCase
{
    private array $savedEnv = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->savedEnv = [
            'OPENAI_API_KEY' => getenv('OPENAI_API_KEY') ?: null,
            'OLLAMA_BASE_URL' => getenv('OLLAMA_BASE_URL') ?: null,
            'OPENAI_MODEL' => getenv('OPENAI_MODEL') ?: null,
            'OLLAMA_MODEL' => getenv('OLLAMA_MODEL') ?: null,
        ];

        foreach (array_keys($this->savedEnv) as $key) {
            putenv($key.'=');
            $_ENV[$key] = '';
            $_SERVER[$key] = '';
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->savedEnv as $key => $value) {
            if (null === $value) {
                putenv($key);
                unset($_ENV[$key], $_SERVER[$key]);
                continue;
            }

            putenv($key.'='.$value);
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }

        parent::tearDown();
    }

    public function testRecommendDestinationReturnsUnavailableMessageWhenNoProviderIsConfigured(): void
    {
        $service = new OpenAiTravelAssistantService(new MockHttpClient());
        $destination = (new Destination())
            ->setNom('Ain Draham Escape')
            ->setRegion('Nord-Ouest')
            ->setVille('Ain Draham')
            ->setDifficulte('Facile')
            ->setDuree('2 jours')
            ->setDescription('Foret et nature');

        $result = $service->recommendDestination([$destination], ['ambiance' => 'Nature']);

        self::assertFalse($result['available']);
        self::assertStringContainsString('OPENAI_API_KEY', $result['message']);
    }

    public function testChatReturnsUnavailableMessageWhenNoProviderIsConfigured(): void
    {
        $service = new OpenAiTravelAssistantService(new MockHttpClient());

        $result = $service->chat('bonjour');

        self::assertFalse($result['available']);
        self::assertStringContainsString('OPENAI_API_KEY', $result['reply']);
    }
}
