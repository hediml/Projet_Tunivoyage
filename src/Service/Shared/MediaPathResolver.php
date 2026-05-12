<?php

namespace App\Service\Shared;

/**
 * Resolves public URLs and detects media types for uploaded files.
 */
final class MediaPathResolver
{
    private string $uploadRoot;

    public function __construct()
    {
        $configured = $_ENV['TUNIVOYAGE_UPLOAD_DIR'] ?? $_SERVER['TUNIVOYAGE_UPLOAD_DIR'] ?? getenv('TUNIVOYAGE_UPLOAD_DIR');
        $root = trim((string) ($configured ?: 'C:/xampp/htdocs/tunivoyage_uploads'));
        $this->uploadRoot = rtrim(str_replace('\\', '/', $root), '/');
    }

    /**
     * Returns a browser-accessible URL for the given relative path.
     * Returns '' if path is empty.
     */
    public function publicUrl(?string $path, string $folder = ''): string
    {
        if (!$path || trim($path) === '') {
            return '';
        }

        $path = trim(str_replace('\\', '/', $path));

        // Already absolute URL
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        // Normalise tunivoyage_uploads/ or uploads/ prefix
        if (str_starts_with($path, 'tunivoyage_uploads/') || str_starts_with($path, '/tunivoyage_uploads/')) {
            return '/' . ltrim($path, '/');
        }

        if (str_starts_with($path, 'uploads/') || str_starts_with($path, '/uploads/')) {
            return '/' . ltrim($path, '/');
        }

        // Bare filename → prepend folder
        if ($folder !== '') {
            return '/tunivoyage_uploads/' . trim($folder, '/') . '/' . ltrim($path, '/');
        }

        return '/' . ltrim($path, '/');
    }

    /**
     * Returns true if the file appears to be an image.
     */
    public function isImage(string $path, string $mimeType = ''): bool
    {
        $imageMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/svg+xml'];
        if ($mimeType !== '' && in_array(strtolower($mimeType), $imageMimes, true)) {
            return true;
        }

        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'], true);
    }

    /**
     * Returns true if the file appears to be audio.
     */
    public function isAudio(string $path, string $mimeType = ''): bool
    {
        if ($mimeType !== '' && str_starts_with(strtolower($mimeType), 'audio/')) {
            return true;
        }

        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return in_array($ext, ['mp3', 'ogg', 'wav', 'webm', 'opus', 'm4a', 'aac', 'flac'], true);
    }
}
