<?php

namespace App\EventSubscriber;

use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class FaceLoginSubscriber implements EventSubscriberInterface
{
    private Security $security;
    private UrlGeneratorInterface $router;

    public function __construct(Security $security, UrlGeneratorInterface $router)
    {
        $this->security = $security;
        $this->router = $router;
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        $route = $request->attributes->get('_route');
        
        // Always allow profiler/wdt in dev
        if ($route && str_starts_with($route, '_')) {
            return;
        }

        // Always allow these routes
        $allowedRoutes = ['app_face_login', 'app_face_login_success', 'app_logout', 'app_login', 'app_register', 'app_forgot_password', 'app_forgot_password_verify', 'app_reset_password_final'];
        if (in_array($route, $allowedRoutes)) {
            return;
        }

        // If user is logged in but hasn't completed face verification
        $user = $this->security->getUser();
        if ($user) {
            $session = $request->getSession();
            // Assuming we check a session variable
            if (!$session->get('face_verified', false)) {
                $response = new RedirectResponse($this->router->generate('app_face_login'));
                $event->setResponse($response);
            }
        }
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => ['onKernelRequest', 0],
        ];
    }
}
