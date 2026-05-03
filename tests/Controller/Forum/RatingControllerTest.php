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
        // On etend le service reel pour eviter d'appeler l'EntityManager (pas de mock PHPUnit)
        $service = new class extends RatingService {
            public function submitRating(Post $post, User $user, int $value): array {
                return [
                    'average' => 4.0,
                    'count' => 1,
                ];
            }
        };

        $controller = new RatingController($service);
        $controller->setContainer(new RatingControllerTestContainer());

        $post = new Post();
        $user = new User();
        $request = new Request([], ['value' => 4]);

        $response = $controller->rate($request, $post, $user);
        
        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
    }

    public function testRateWithoutUser(): void
    {
        $service = new RatingService();
        $controller = new RatingController($service);
        $controller->setContainer(new RatingControllerTestContainer());

        $post = new Post();
        $request = new Request([], ['value' => 4]);

        $response = $controller->rate($request, $post, null);
        
        $this->assertSame(Response::HTTP_UNAUTHORIZED, $response->getStatusCode());
    }
}

class RatingControllerTestContainer implements ContainerInterface {
    public function get(string $id) { 
        if ($id === 'parameter_bag') return new class { public function get() { return ''; } };
        throw new \RuntimeException($id); 
    }
    public function has(string $id): bool { return $id === 'parameter_bag'; }
}
