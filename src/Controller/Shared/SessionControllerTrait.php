<?php

namespace App\Controller\Shared;

use App\Entity\Utilisateur\User;
use App\Repository\Utilisateur\UserRepository;
use App\Security\SessionAuth;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;

trait SessionControllerTrait
{
    private function requireLegacyLogin(SessionAuth $legacyAuth, Request $request): ?RedirectResponse
    {
        if ($legacyAuth->isAuthenticated()) {
            return null;
        }

        return $this->redirect($legacyAuth->getLoginUrl($request->getRequestUri()));
    }

    private function requireLegacyAdmin(SessionAuth $legacyAuth, Request $request): ?RedirectResponse
    {
        if (!$legacyAuth->isAuthenticated()) {
            return $this->redirect($legacyAuth->getLoginUrl($request->getRequestUri()));
        }

        if ($legacyAuth->isAdmin()) {
            return null;
        }

        $this->addFlash('error', 'Cette section est reservee a l administration.');

        return $this->redirect($legacyAuth->getAdminUrl());
    }

    private function getLegacyAuthenticatedUser(SessionAuth $legacyAuth, UserRepository $userRepository): ?User
    {
        $userId = $legacyAuth->getUserId();
        if (!$userId) {
            return null;
        }

        $user = $userRepository->find($userId);
        if ($user instanceof User) {
            return $user;
        }

        $legacyAuth->clear();

        return null;
    }
}
