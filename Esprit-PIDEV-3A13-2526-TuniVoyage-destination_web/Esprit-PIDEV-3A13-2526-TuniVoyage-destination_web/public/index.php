<?php

use App\Kernel;
use Symfony\Component\Dotenv\Dotenv;

$sessionDir = dirname(__DIR__).'/var/sessions/native';
if (!is_dir($sessionDir)) {
    @mkdir($sessionDir, 0777, true);
}
if (is_dir($sessionDir) && session_status() === PHP_SESSION_NONE) {
    session_save_path($sessionDir);
}

$requestPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
$normalizedPath = rtrim(str_replace('\\', '/', $requestPath), '/');
if ('' === $normalizedPath) {
    $normalizedPath = '/';
}

$legacyExactPaths = [
    '/',
    '/index.php',
    '/home',
    '/login',
    '/register',
    '/verify',
    '/profile',
    '/forum',
    '/messages',
    '/chat',
    '/logout',
    '/admin',
    '/admin/users',
    '/face-login',
    '/face-login/success',
    '/delete-account',
];

$legacyPrefixes = [
    '/login/',
    '/register/',
    '/verify/',
    '/profile/',
    '/forum/',
    '/messages/',
    '/chat/',
    '/logout/',
    '/admin/users/',
];

$isLegacyRoute = in_array($normalizedPath, $legacyExactPaths, true);
if (!$isLegacyRoute) {
    foreach ($legacyPrefixes as $prefix) {
        if (str_starts_with($requestPath, $prefix)) {
            $isLegacyRoute = true;
            break;
        }
    }
}

if ($isLegacyRoute) {
    require_once dirname(__DIR__).'/vendor/autoload.php';

    if (class_exists(Dotenv::class) && is_file(dirname(__DIR__).'/.env')) {
        (new Dotenv())->bootEnv(dirname(__DIR__).'/.env');
    }

    chdir(dirname(__DIR__));
    require dirname(__DIR__).'/index.php';

    return;
}

// Start the native session so Symfony's php_bridge can read legacy session data
// (e.g., user_id set by the legacy login flow)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once dirname(__DIR__).'/vendor/autoload_runtime.php';

return function (array $context) {
    return new Kernel($context['APP_ENV'], (bool) $context['APP_DEBUG']);
};
