<?php

namespace App\Controller\Shared;

use App\Entity\Utilisateur\User;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;

trait SessionAccessControllerTrait
{
    private function requireLogin(Request $request): ?RedirectResponse
    {
        if ($this->getUser() !== null) {
            return null;
        }

        return $this->redirectToRoute('app_login', [
            'redirect' => $request->getRequestUri(),
        ]);
    }

    private function requireAdmin(Request $request): ?RedirectResponse
    {
        if ($this->getUser() === null) {
            return $this->redirectToRoute('app_login', [
                'redirect' => $request->getRequestUri(),
            ]);
        }

        if ($this->isGranted('ROLE_ADMIN')) {
            return null;
        }

        $this->addFlash('error', 'Cette section est reservee a l administration.');

        return $this->redirectToRoute('app_admin_dashboard');
    }

    private function getAuthenticatedUser(): ?User
    {
        $user = $this->getUser();

        return $user instanceof User ? $user : null;
    }
}
