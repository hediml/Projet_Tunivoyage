<?php

namespace App\EventSubscriber;

use App\Entity\Utilisateur\User;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\RouterInterface;

final class AdminAreaSubscriber implements EventSubscriberInterface
{
    /**
     * Paths an authenticated admin can still access outside /admin.
     *
     * @var string[]
     */
    private const ALLOWED_EXACT_PATHS = [
        '/logout',
    ];

    /**
     * Prefixes excluded from forced admin redirection.
     *
     * @var string[]
     */
    private const ALLOWED_PREFIXES = [
        '/admin',
        '/_wdt',
        '/_profiler',
        '/_error',
        '/css',
        '/js',
        '/images',
        '/build',
        '/assets',
        '/uploads',
        '/tunivoyages_uploads',
        '/tunivoyage_uploads',
        '/styles',
    ];

    public function __construct(
        private readonly Security $security,
        private readonly RouterInterface $router,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => ['onKernelRequest', 10],
        ];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $user = $this->security->getUser();
        if (!$user instanceof User || !$user->isAdmin()) {
            return;
        }

        $request = $event->getRequest();
        $path = $request->getPathInfo();
        if ($this->isAllowedPath($path)) {
            return;
        }

        $dashboardUrl = $this->router->generate('app_admin_dashboard');
        if ($path === $dashboardUrl) {
            return;
        }

        $event->setResponse(new RedirectResponse($dashboardUrl));
    }

    private function isAllowedPath(string $path): bool
    {
        if (in_array($path, self::ALLOWED_EXACT_PATHS, true)) {
            return true;
        }

        foreach (self::ALLOWED_PREFIXES as $prefix) {
            if (str_starts_with($path, $prefix)) {
                return true;
            }
        }

        return false;
    }
}
