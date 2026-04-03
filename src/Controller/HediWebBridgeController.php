<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\User\UserInterface;

class HediWebBridgeController extends AbstractController
{
    #[Route('/forum', name: 'app_hedi_web_forum')]
    #[Route('/forum/', name: 'app_hedi_web_forum_slash')]
    public function forum(Request $request): RedirectResponse
    {
        $this->syncHediWebSession($request, $this->getUser());

        return $this->redirect($this->resolveTargetUrl(
            'HEDI_WEB_FORUM_URL',
            '/hedi_web/index.php?action=posts'
        ));
    }

    #[Route('/messages', name: 'app_hedi_web_messages')]
    #[Route('/messages/', name: 'app_hedi_web_messages_slash')]
    public function messages(Request $request): RedirectResponse
    {
        $this->syncHediWebSession($request, $this->getUser());

        return $this->redirect($this->resolveTargetUrl(
            'HEDI_WEB_MESSAGES_URL',
            '/hedi_web/index.php?action=messages'
        ));
    }

    private function resolveTargetUrl(string $envKey, string $default): string
    {
        $value = $_ENV[$envKey] ?? getenv($envKey) ?: '';
        $url = trim((string) $value);

        return $url !== '' ? $url : $default;
    }

    private function syncHediWebSession(Request $request, ?UserInterface $user): void
    {
        $session = $request->getSession();
        if ($session === null) {
            return;
        }

        if (!$session->isStarted()) {
            $session->start();
        }

        if ($user === null) {
            $session->remove('user_id');
            $session->remove('username');
            $session->remove('email');
            $session->remove('role');
            unset($_SESSION['user_id'], $_SESSION['username'], $_SESSION['email'], $_SESSION['role']);
            $session->save();
            return;
        }

        $id = $this->extractUserId($user);
        if ($id !== null) {
            $session->set('user_id', $id);
            $_SESSION['user_id'] = $id;
        } else {
            unset($_SESSION['user_id']);
        }

        $username = $this->extractUsername($user);
        if ($username !== '') {
            $session->set('username', $username);
            $_SESSION['username'] = $username;
        } else {
            unset($_SESSION['username']);
        }

        $email = $this->extractEmail($user);
        if ($email !== '') {
            $session->set('email', $email);
            $_SESSION['email'] = $email;
        } else {
            unset($_SESSION['email']);
        }

        $roles = method_exists($user, 'getRoles') ? (array) $user->getRoles() : [];
        $role = in_array('ROLE_ADMIN', $roles, true) ? 'ROLE_ADMIN' : ($roles[0] ?? 'ROLE_USER');
        $session->set('role', $role);
        $_SESSION['role'] = $role;
        $session->save();
    }

    private function extractUserId(UserInterface $user): ?int
    {
        if (method_exists($user, 'getIdUser')) {
            $value = $user->getIdUser();
            return is_numeric($value) ? (int) $value : null;
        }

        if (method_exists($user, 'getId')) {
            $value = $user->getId();
            return is_numeric($value) ? (int) $value : null;
        }

        return null;
    }

    private function extractUsername(UserInterface $user): string
    {
        if (method_exists($user, 'getUsername')) {
            $value = (string) $user->getUsername();
            if ($value !== '') {
                return $value;
            }
        }

        $identifier = (string) $user->getUserIdentifier();
        if ($identifier !== '' && str_contains($identifier, '@')) {
            $localPart = explode('@', $identifier, 2)[0];
            return $localPart !== '' ? $localPart : $identifier;
        }

        return $identifier;
    }

    private function extractEmail(UserInterface $user): string
    {
        if (method_exists($user, 'getEmail')) {
            $value = (string) $user->getEmail();
            if ($value !== '') {
                return $value;
            }
        }

        $identifier = (string) $user->getUserIdentifier();
        return str_contains($identifier, '@') ? $identifier : '';
    }
}
