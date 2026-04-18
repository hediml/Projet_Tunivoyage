<?php

namespace App\Service\Shared;

use Symfony\Component\HttpFoundation\RequestStack;

final class MediaPathResolver
{
    public function __construct(
        private readonly RequestStack $requestStack,
    ) {
    }

    public function normalizeStoredPath(?string $path, ?string $fallbackFolder = null): string
    {
        $value = trim((string) $path);
        if ($value === '') {
            return '';
        }

        $normalized = str_replace('\\', '/', $value);

        if (preg_match('#(?:^|/)(uploads/.+)$#i', $normalized, $matches)) {
            return ltrim($matches[1], '/');
        }

        if (preg_match('#(?:^|/)(uploads/(posts|messages|profiles|forum|destinations)/[^?]+)$#i', $normalized, $matches)) {
            return 'uploads/'.$matches[2].'/'.basename($matches[1]);
        }

        if (preg_match('#(?:^|/)(posts|messages|profiles|forum|destinations)/([^/?\#]+)$#i', $normalized, $matches)) {
            return 'uploads/'.strtolower($matches[1]).'/'.$matches[2];
        }

        if (preg_match('#^https?://#i', $normalized)) {
            $parsedPath = parse_url($normalized, PHP_URL_PATH);
            if (is_string($parsedPath) && $parsedPath !== '') {
                return $this->normalizeStoredPath($parsedPath, $fallbackFolder);
            }

            return $normalized;
        }

        if ($fallbackFolder) {
            return 'uploads/'.trim($fallbackFolder, '/\\').'/'.basename($normalized);
        }

        return ltrim($normalized, '/');
    }

    public function publicUrl(?string $path, ?string $fallbackFolder = null): string
    {
        $normalized = $this->normalizeStoredPath($path, $fallbackFolder);
        if ($normalized === '') {
            return '';
        }

        if (preg_match('#^https?://#i', $normalized) || str_starts_with($normalized, '/')) {
            return $normalized;
        }

        // Use basePath (without index.php) so static media URLs stay valid in all environments.
        $baseUrl = rtrim((string) ($this->requestStack->getCurrentRequest()?->getBasePath() ?? ''), '/');

        return ('' !== $baseUrl ? $baseUrl : '').'/'.ltrim($normalized, '/');
    }

    public function isImage(?string $path, ?string $fileType = null): bool
    {
        $type = strtolower(trim((string) $fileType));
        if ($type !== '' && (str_starts_with($type, 'image/') || 'image' === $type)) {
            return true;
        }

        $normalizedPath = str_replace('\\', '/', (string) $path);
        $parsedPath = parse_url($normalizedPath, PHP_URL_PATH);
        $extension = strtolower(pathinfo((string) ($parsedPath ?: $normalizedPath), PATHINFO_EXTENSION));

        return in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'], true);
    }
<<<<<<< HEAD

    public function isAudio(?string $path, ?string $fileType = null): bool
    {
        $type = strtolower(trim((string) $fileType));
        if ($type !== '' && str_starts_with($type, 'audio/')) {
            return true;
        }

        $normalizedPath = str_replace('\\', '/', (string) $path);
        $parsedPath = parse_url($normalizedPath, PHP_URL_PATH);
        $extension = strtolower(pathinfo((string) ($parsedPath ?: $normalizedPath), PATHINFO_EXTENSION));

        return in_array($extension, ['mp3', 'wav', 'ogg', 'oga', 'm4a', 'aac', 'webm'], true);
    }
=======
>>>>>>> origin/HEDI_WEB1
}
