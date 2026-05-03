<?php

namespace App\Tests\Controller\Forum;

use App\Controller\Forum\ContentFilterController;
use App\Service\Forum\ContentFilterService;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class ContentFilterControllerTest extends TestCase
{
    public function testCheckWithCleanContent(): void
    {
        $service = $this->createMock(ContentFilterService::class);
        $service->expects($this->once())
            ->method('filterContent')
            ->with('Bonjour')
            ->willReturn([
                'isClean' => true,
                'filteredContent' => 'Bonjour',
                'violations' => [],
                'action' => null,
            ]);

        $controller = new ContentFilterController($service);

        $request = new Request([], ['content' => 'Bonjour']);
        $response = $controller->check($request);
        $data = json_decode((string) $response->getContent(), true);

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $this->assertTrue($data['isClean']);
    }

    public function testCheckWithBlockedContent(): void
    {
        $service = $this->createMock(ContentFilterService::class);
        $service->expects($this->once())
            ->method('filterContent')
            ->with('Tu es un connard')
            ->willReturn([
                'isClean' => false,
                'filteredContent' => 'Tu es un connard',
                'violations' => ['connard'],
                'action' => 'block',
            ]);

        $controller = new ContentFilterController($service);

        $request = new Request([], ['content' => 'Tu es un connard']);
        $response = $controller->check($request);
        $data = json_decode((string) $response->getContent(), true);

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $this->assertFalse($data['isClean']);
        $this->assertSame('block', $data['action']);
    }
}

