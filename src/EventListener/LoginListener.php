<?php

namespace App\EventListener;

use App\Entity\Utilisateur\User;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Security\Http\Event\InteractiveLoginEvent;

#[AsEventListener(event: 'security.interactive_login', method: 'onSecurityInteractiveLogin')]
final class LoginListener
{
    public function onSecurityInteractiveLogin(InteractiveLoginEvent $event): void
    {
        $user = $event->getAuthenticationToken()->getUser();

        if (!$user instanceof User) {
            return;
        }

        // Ensure session is started if not already
        if (PHP_SESSION_ACTIVE !== session_status()) {
            @session_start();
        }

        // Sync to legacy session
        $_SESSION['user_id'] = $user->getId();
        $_SESSION['username'] = $user->getUsername();
        $_SESSION['email'] = $user->getEmail();
        $_SESSION['role'] = in_array('ROLE_ADMIN', $user->getRoles()) ? 'ROLE_ADMIN' : 'ROLE_USER';
        $_SESSION['photo_profil'] = $user->getPhotoProfil();
    }
}
