<?php

namespace App\Service\Shared;

use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\String\Slugger\SluggerInterface;

final class SocialUploadStorage
{
    private string $uploadRoot;

    public function __construct(
        KernelInterface $kernel,
        private readonly SluggerInterface $slugger,
        private readonly MediaPathResolver $mediaPathResolver,
    ) {
        $configured = $_ENV['TUNIVOYAGE_UPLOAD_DIR'] ?? $_SERVER['TUNIVOYAGE_UPLOAD_DIR'] ?? getenv('TUNIVOYAGE_UPLOAD_DIR');
        $root = trim((string) ($configured ?: 'public/uploads'));

        if (!str_starts_with($root, '/') && !preg_match('/^[A-Za-z]:[\\\\\\/]/', $root)) {
            $root = $kernel->getProjectDir().'/'.$root;
        }

        $this->uploadRoot = rtrim(str_replace('\\', '/', $root), '/');
    }

    public function store(UploadedFile $uploadedFile, string $folder): string
    {
        $normalizedFolder = trim(str_replace('\\', '/', $folder), '/');
        $targetDirectory = $this->uploadRoot.'/'.($normalizedFolder !== '' ? $normalizedFolder : '');
        $targetDirectory = rtrim($targetDirectory, '/');

        if (!is_dir($targetDirectory) && !@mkdir($targetDirectory, 0775, true) && !is_dir($targetDirectory)) {
            throw new \RuntimeException(sprintf('Impossible de creer le dossier d upload: %s', $targetDirectory));
        }

        $originalFilename = pathinfo($uploadedFile->getClientOriginalName(), PATHINFO_FILENAME);
        $safeFilename = (string) $this->slugger->slug($originalFilename !== '' ? $originalFilename : 'fichier');
        $extension = $uploadedFile->guessExtension() ?: $uploadedFile->getClientOriginalExtension() ?: 'bin';
        $newFilename = sprintf('%s-%s.%s', $safeFilename, uniqid('', true), strtolower($extension));

        $uploadedFile->move($targetDirectory, $newFilename);

        return sprintf('uploads/%s/%s', $normalizedFolder, $newFilename);
    }

    public function remove(?string $storedPath, ?string $fallbackFolder = null): void
    {
        $normalized = $this->mediaPathResolver->normalizeStoredPath($storedPath, $fallbackFolder);
        if ($normalized === '' || !str_starts_with($normalized, 'tunivoyage_uploads/')) {
            return;
        }

        $withinRoot = ltrim(substr($normalized, strlen('tunivoyage_uploads/')), '/');
        if ($withinRoot === '') {
            return;
        }

        $absolutePath = $this->uploadRoot.'/'.str_replace('\\', '/', $withinRoot);
        if (is_file($absolutePath)) {
            @unlink($absolutePath);
        }
    }
}
