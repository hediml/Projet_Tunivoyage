<?php

namespace App\Tests\Controller\Forum;

use App\Controller\Forum\ForumController;
use App\Entity\Utilisateur\User;
use App\Service\Forum\ForumService;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;

class ForumControllerTest extends TestCase
{
    public function testCreatePostRedirectsToLogin()
    {
        $service = new ForumService();
        
        // Faux client HTTP
        $client = new class implements \Symfony\Contracts\HttpClient\HttpClientInterface {
            public function request($m, $u, $o = []): \Symfony\Contracts\HttpClient\ResponseInterface { throw new \Exception(); }
            public function stream($r, $t = null): \Symfony\Contracts\HttpClient\ResponseStreamInterface { throw new \Exception(); }
            public function withOptions($o): static { return $this; }
        };

        $controller = new ForumController($client);
        
        $router = new class {
            public function generate() { return '/login'; }
        };

        $controller->setContainer(new ForumControllerTestContainer(['router' => $router]));

        $request = new Request();
        $response = $controller->create($request, $service, null);

        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertSame('/login', $response->getTargetUrl());
    }
}

class ForumControllerTestContainer implements ContainerInterface {
    public function __construct(private array $services = []) {}
    public function get(string $id) { 
        if (isset($this->services[$id])) return $this->services[$id];
        if ($id === 'parameter_bag') return new class { public function get() { return ''; } };
        throw new \RuntimeException($id); 
    }
    public function has(string $id): bool { return isset($this->services[$id]) || $id === 'parameter_bag'; }
}
