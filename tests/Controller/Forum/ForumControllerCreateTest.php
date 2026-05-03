<?php

namespace App\Tests\Controller\Forum;

use App\Controller\Forum\ForumController;
use App\Entity\Forum\Post;
use App\Entity\Utilisateur\User;
use App\Service\Forum\ForumService;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Flash\FlashBagInterface;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class ForumControllerCreateTest extends TestCase
{
    public function testCreatePostRedirectsToLoginIfUserNotAuthenticated(): void
    {
        $client = $this->createMock(HttpClientInterface::class);
        $forumService = $this->createMock(ForumService::class);
        $controller = new ForumController($client);

        // Mock du Router pour rediriger vers la page de login
        $router = $this->createMock(RouterInterface::class);
        $router->expects($this->once())
            ->method('generate')
            ->with('app_login')
            ->willReturn('/login');

        $container = $this->createMock(ContainerInterface::class);
        $container->method('has')->with('router')->willReturn(true);
        $container->method('get')->willReturnMap([
            ['router', $router],
        ]);
        $controller->setContainer($container);

        $request = new Request();
        $response = $controller->create($request, $forumService, null);

        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertSame('/login', $response->getTargetUrl());
    }

    public function testCreatePostSuccessfully(): void
    {
        $client = $this->createMock(HttpClientInterface::class);
        
        // 1. On s'attend à ce que forumService crée le post avec succès (retourne null = pas d'erreur)
        $forumService = $this->createMock(ForumService::class);
        $forumService->expects($this->once())
            ->method('createPost')
            ->willReturn(null);

        $controller = new ForumController($client);

        $user = new User();
        $request = new Request();

        // 2. Mocker le Formulaire Symfony
        $form = $this->createMock(FormInterface::class);
        $form->method('isSubmitted')->willReturn(true);
        $form->method('isValid')->willReturn(true);
        
        // Pour simuler la ligne: $form->get('imageFile')->getData()
        $imageFieldMock = $this->createMock(FormInterface::class);
        $imageFieldMock->method('getData')->willReturn(null);
        $form->method('get')->with('imageFile')->willReturn($imageFieldMock);

        $formFactory = $this->createMock(FormFactoryInterface::class);
        $formFactory->method('create')->willReturn($form);

        // 3. Mocker le Routeur pour la redirection finale vers app_forum_index
        $router = $this->createMock(RouterInterface::class);
        $router->method('generate')->with('app_forum_index')->willReturn('/forum/');

        // 4. Mocker la vérification des permissions (l'utilisateur n'est pas ADMIN)
        $authChecker = $this->createMock(AuthorizationCheckerInterface::class);
        $authChecker->method('isGranted')->with('ROLE_ADMIN')->willReturn(false);

        // 5. Mocker les Flash Messages (addFlash)
        $flashBag = $this->createMock(FlashBagInterface::class);
        $flashBag->expects($this->once())->method('add')->with('success', 'Publication ajoutee avec succes.');
        
        $session = $this->createMock(Session::class);
        $session->method('getFlashBag')->willReturn($flashBag);
        
        $requestStack = $this->createMock(RequestStack::class);
        $requestStack->method('getSession')->willReturn($session);

        // 6. Injection des Mocks dans le Container isolé du contrôleur
        $container = $this->createMock(ContainerInterface::class);
        $container->method('has')->willReturn(true);
        $container->method('get')->willReturnMap([
            ['form.factory', $formFactory],
            ['router', $router],
            ['security.authorization_checker', $authChecker],
            ['request_stack', $requestStack],
        ]);

        $controller->setContainer($container);

        // Exécution de l'action
        $response = $controller->create($request, $forumService, $user);

        // Assertions finales
        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertSame('/forum/', $response->getTargetUrl());
    }
}
