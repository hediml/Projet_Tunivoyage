<?php

namespace App\Tests\Controller\Forum;

use App\Controller\Forum\AiCorrectionController;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\HttpFoundation\Request;

class AiCorrectionControllerTest extends TestCase
{
    private ?string $originalGroqKey = null;

    protected function setUp(): void
    {
        $this->originalGroqKey = $_ENV['GROQ_API_KEY'] ?? null;
        $_ENV['GROQ_API_KEY'] = 'test_groq_api_key_123';
    }

    protected function tearDown(): void
    {
        if ($this->originalGroqKey !== null) {
            $_ENV['GROQ_API_KEY'] = $this->originalGroqKey;
        } else {
            unset($_ENV['GROQ_API_KEY']);
        }
    }

    public function testCorrectionWithEmptyContent(): void
    {
        $client = new MockHttpClient();
        $controller = new AiCorrectionController($client);
        $controller->setContainer(new AiCorrectionWorkshopContainer());

        $request = new Request([], ['content' => '   ']);
        $response = $controller->correct($request);
        
        $data = json_decode((string) $response->getContent(), true);

        $this->assertFalse($data['success']);
        $this->assertSame('Le texte est vide.', $data['error']);
    }

    public function testCorrectionWithoutApiKeyFails(): void
    {
        unset($_ENV['GROQ_API_KEY']);

        $client = new MockHttpClient();
        $controller = new AiCorrectionController($client);
        $controller->setContainer(new AiCorrectionWorkshopContainer());

        $request = new Request([], ['content' => 'Texte a corriger']);
        $response = $controller->correct($request);
        
        $data = json_decode((string) $response->getContent(), true);

        $this->assertFalse($data['success']);
        $this->assertSame('Clé API Groq non configurée.', $data['error']);
    }

    public function testSuccessfulCorrectionFromGroq(): void
    {
        $mockResponse = new MockResponse(json_encode([
            'choices' => [
                [
                    'message' => [
                        'content' => 'Texte corrigé.'
                    ]
                ]
            ]
        ]));

        $client = new MockHttpClient($mockResponse);
        $controller = new AiCorrectionController($client);
        $controller->setContainer(new AiCorrectionWorkshopContainer());

        $request = new Request([], ['content' => 'texte corigé']);
        $response = $controller->correct($request);
        
        $data = json_decode((string) $response->getContent(), true);

        $this->assertTrue($data['success']);
        $this->assertSame('Texte corrigé.', $data['corrected']);
        $this->assertTrue($data['changes']);
    }
}

class AiCorrectionWorkshopContainer implements ContainerInterface
{
    public function get(string $id)
    {
        // On retourne des mocks si le contrôleur a besoin de dépendances internes (ex: twig, router)
        // Mais AiCorrectionController ne fait que $this->json()
        throw new \RuntimeException('Service non défini: ' . $id);
    }

    public function has(string $id): bool
    {
        return false;
    }
}
