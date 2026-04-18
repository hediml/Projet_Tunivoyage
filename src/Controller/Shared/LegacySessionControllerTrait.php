<?php

namespace App\Controller\Shared;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Security\LegacySessionAuth;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;

trait LegacySessionControllerTrait
{
    private function requireLegacyLogin(LegacySessionAuth $legacyAuth, Request $request): ?RedirectResponse
    {
        if ($legacyAuth->isAuthenticated()) {
            return null;
        }

        return $this->redirect($legacyAuth->getLoginUrl($request->getRequestUri()));
    }

    private function requireLegacyAdmin(LegacySessionAuth $legacyAuth, Request $request): ?RedirectResponse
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

    private function getLegacyAuthenticatedUser(LegacySessionAuth $legacyAuth, UserRepository $userRepository): ?User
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
