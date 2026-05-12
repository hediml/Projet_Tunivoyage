<?php

namespace App\Service\Shared;

use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * Handles social (forum/messages) image uploads.
 * Stores files in the tunivoyage_uploads directory.
 */
final class SocialUploadStorage
{
    private string $uploadRoot;

    public function __construct()
    {
        $configured = $_ENV['TUNIVOYAGE_UPLOAD_DIR'] ?? $_SERVER['TUNIVOYAGE_UPLOAD_DIR'] ?? getenv('TUNIVOYAGE_UPLOAD_DIR');
        $root = trim((string) ($configured ?: 'C:/xampp/htdocs/tunivoyage_uploads'));
        $this->uploadRoot = rtrim(str_replace('\\', '/', $root), '/');
    }

    /**
     * Stores an uploaded file in the given folder and returns the relative path.
     */
    public function store(UploadedFile $file, string $folder): string
    {
        $folder = trim(str_replace('\\', '/', $folder), '/');
        $targetDir = $this->uploadRoot . '/' . $folder;

        if (!is_dir($targetDir) && !@mkdir($targetDir, 0775, true) && !is_dir($targetDir)) {
            throw new \RuntimeException(sprintf('Impossible de creer le dossier d upload: %s', $targetDir));
        }

        $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $safeOriginal = preg_replace('/[^a-zA-Z0-9._-]/', '_', $originalName) ?: 'file';
        $extension = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'bin');
        $newFilename = sprintf('%s-%s.%s', $safeOriginal, uniqid('', true), $extension);

        $file->move($targetDir, $newFilename);

        return 'tunivoyage_uploads/' . $folder . '/' . $newFilename;
    }

    /**
     * Removes a stored file (safe – does nothing if path is invalid or file doesn't exist).
     */
    public function remove(?string $path, string $folder = ''): void
    {
        if (!$path || !str_starts_with($path, 'tunivoyage_uploads/')) {
            return;
        }

        $relative = ltrim(substr($path, strlen('tunivoyage_uploads/')), '/');
        if ($relative === '') {
            return;
        }

        $absolute = $this->uploadRoot . '/' . $relative;
        if (is_file($absolute)) {
            @unlink($absolute);
        }
    }

    public function getUploadRoot(): string
    {
        return $this->uploadRoot;
    }
}
