<?php

namespace App\Security;

use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use App\Entity\Utilisateur\User;

final class SessionAuth
{
    private const ADMIN_EMAIL_SUFFIX = '.tunivoyage.com@gmail.com';

    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly TokenStorageInterface $tokenStorage,
    ) {
    }

    public function isAuthenticated(): bool
    {
        return null !== $this->getUserId();
    }

    public function isAdmin(): bool
    {
        $this->ensureStarted();

        $token = $this->tokenStorage->getToken();
        $user = $token?->getUser();
        if ($user instanceof User) {
            return $user->isAdmin();
        }

        $role = strtoupper(trim((string) ($_SESSION['role'] ?? '')));
        if (in_array($role, ['ROLE_ADMIN', 'ADMIN'], true)) {
            return true;
        }

        $email = strtolower(trim((string) ($_SESSION['email'] ?? '')));

        return '' !== $email && str_ends_with($email, self::ADMIN_EMAIL_SUFFIX);
    }

    public function getUserId(): ?int
    {
        $this->ensureStarted();

        if (!isset($_SESSION['user_id'])) {
            $this->syncFromToken();
        }

        $userId = (int) ($_SESSION['user_id'] ?? 0);

        return $userId > 0 ? $userId : null;
    }

    public function getUsername(): string
    {
        $this->ensureStarted();

        return trim((string) ($_SESSION['username'] ?? ''));
    }

    public function getEmail(): string
    {
        $this->ensureStarted();

        return trim((string) ($_SESSION['email'] ?? ''));
    }

    public function getProfilePhotoUrl(): string
    {
        $this->ensureStarted();

        $value = trim((string) ($_SESSION['photo_profil'] ?? ''));
        if ('' === $value) {
            return '';
        }

        $normalized = str_replace('\\', '/', $value);

        if (preg_match('#^https?://#i', $normalized)) {
            $path = parse_url($normalized, PHP_URL_PATH);
            if (\is_string($path) && preg_match('#(?:^|/)(tunivoyage_uploads/.+)$#i', $path, $matches)) {
                return $this->getPath(ltrim($matches[1], '/'));
            }

            return $normalized;
        }

        if (preg_match('#(?:^|/)(tunivoyage_uploads/.+)$#i', $normalized, $matches)) {
            return $this->getPath(ltrim($matches[1], '/'));
        }

        if (str_starts_with($normalized, '/')) {
            return $normalized;
        }

        if (str_starts_with($normalized, 'uploads/')) {
            return $this->getPath('tunivoyage_uploads/profiles/'.basename($normalized));
        }

        return $this->getPath('tunivoyage_uploads/profiles/'.basename($normalized));
    }

    public function getRoleLabel(): string
    {
        return $this->isAdmin() ? 'ADMIN' : 'CLIENT';
    }

    public function getPath(string $path = ''): string
    {
        $baseUrl = rtrim((string) ($this->requestStack->getCurrentRequest()?->getBaseUrl() ?? ''), '/');
        $normalized = ltrim($path, '/');

        if ('' === $normalized) {
            return '' === $baseUrl ? '/' : $baseUrl.'/';
        }

        return ('' === $baseUrl ? '' : $baseUrl).'/'.$normalized;
    }

    public function getLoginUrl(?string $next = null): string
    {
        $url = $this->getPath('login/');

        if (null !== $next && '' !== trim($next)) {
            $url .= '?next='.rawurlencode($next);
        }

        return $url;
    }

    public function getLogoutUrl(): string
    {
        return $this->getPath('logout/');
    }

    public function getProfileUrl(): string
    {
        return $this->getPath('profile/');
    }

    public function getForumUrl(): string
    {
        return $this->getPath('forum/');
    }

    public function getMessagesUrl(): string
    {
        return $this->getPath('messages/');
    }

    public function getAdminUrl(): string
    {
        return $this->getPath('admin/');
    }

    public function clear(): void
    {
        $this->ensureStarted();

        unset(
            $_SESSION['user_id'],
            $_SESSION['username'],
            $_SESSION['role'],
            $_SESSION['email'],
            $_SESSION['photo_profil'],
            $_SESSION['is_verified']
        );
    }

    public function ensureStarted(): void
    {
        if ('cli' === PHP_SAPI || 'phpdbg' === PHP_SAPI) {
            return;
        }

        if (PHP_SESSION_ACTIVE !== session_status()) {
            $this->configureSavePath();
            session_start();
        }
    }

    private function configureSavePath(): void
    {
        $sessionDir = dirname(__DIR__, 2).'/var/sessions/native';

        if (!is_dir($sessionDir) && !@mkdir($sessionDir, 0777, true) && !is_dir($sessionDir)) {
            return;
        }

        session_save_path($sessionDir);
    }

    private function syncFromToken(): void
    {
        $token = $this->tokenStorage->getToken();
        $user = $token?->getUser();

        if ($user instanceof User) {
            $_SESSION['user_id'] = $user->getId();
            $_SESSION['username'] = $user->getUsername();
            $_SESSION['email'] = $user->getEmail();
            $_SESSION['role'] = in_array('ROLE_ADMIN', $user->getRoles()) ? 'ROLE_ADMIN' : 'ROLE_USER';
            $_SESSION['photo_profil'] = $user->getPhotoProfil();
        }
    }
}
