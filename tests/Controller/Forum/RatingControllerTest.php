<?php

namespace App\Tests\Controller\Forum;

use App\Controller\Forum\RatingController;
use App\Entity\Forum\Post;
use App\Entity\Utilisateur\User;
use App\Service\Forum\RatingService;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class RatingControllerTest extends TestCase
{
    public function testRateWithAuthenticatedUser(): void
    {
        $service = $this->createMock(RatingService::class);
        $service->expects($this->once())
            ->method('submitRating')
            ->willReturn([
                'success' => true,
                'average' => 4.0,
                'count' => 1,
                'userRating' => 4,
                'distribution' => [1 => 0, 2 => 0, 3 => 0, 4 => 1, 5 => 0],
            ]);

        $controller = new RatingController($service);
        $controller->setContainer(new WorkshopControllerContainer());

        $post = (new Post())->setContent('Post controller test');
        $user = $this->createMock(User::class);
        $request = new Request([], ['value' => 4]);

        $response = $controller->rate($request, $post, $user);
        $data = json_decode((string) $response->getContent(), true);

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $this->assertTrue($data['success']);
        $this->assertSame(4.0, (float) $data['average']);
        $this->assertSame(1, $data['count']);
        $this->assertSame(4, $data['userRating']);
    }

    public function testRateWithoutAuthenticatedUser(): void
    {
        $service = $this->createMock(RatingService::class);
        $controller = new RatingController($service);
        $controller->setContainer(new WorkshopControllerContainer());

        $post = (new Post())->setContent('Post controller test');
        $request = new Request([], ['value' => 4]);

        $response = $controller->rate($request, $post, null);
        $data = json_decode((string) $response->getContent(), true);

        $this->assertSame(Response::HTTP_UNAUTHORIZED, $response->getStatusCode());
        $this->assertArrayHasKey('error', $data);
    }

}

class WorkshopControllerContainer implements ContainerInterface
{
    public function get(string $id)
    {
        throw new \RuntimeException('Service non disponible: ' . $id);
    }

    public function has(string $id): bool
    {
        return false;
    }
}
