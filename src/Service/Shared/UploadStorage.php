<?php

namespace App\Service\Shared;

use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\String\Slugger\SluggerInterface;

final class UploadStorage
{
    private string $uploadRoot;

    public function __construct(
        KernelInterface $kernel,
    )
    {
        $configured = $_ENV['TUNIVOYAGE_BOUTIQUE_UPLOAD_DIR']
            ?? $_SERVER['TUNIVOYAGE_BOUTIQUE_UPLOAD_DIR']
            ?? getenv('TUNIVOYAGE_BOUTIQUE_UPLOAD_DIR');

        $root = trim((string) ($configured ?: 'C:/xampp/htdocs/tunivoyages_uploads'));

        if (!str_starts_with($root, '/') && !preg_match('/^[A-Za-z]:[\\\\\\/]/', $root)) {
            $root = $kernel->getProjectDir().'/'.$root;
        }

        $this->uploadRoot = rtrim(str_replace('\\', '/', $root), '/');
    }

    public function getUploadRoot(): string
    {
        return $this->uploadRoot;
    }

    public function storeUploadedFile(UploadedFile $uploadedFile, string $folder, SluggerInterface $slugger): string
    {
        $normalizedFolder = trim(str_replace('\\', '/', $folder), '/');
        $targetDirectory = $this->uploadRoot.'/'.($normalizedFolder !== '' ? $normalizedFolder : '');
        $targetDirectory = rtrim($targetDirectory, '/');

        if (!is_dir($targetDirectory) && !@mkdir($targetDirectory, 0775, true) && !is_dir($targetDirectory)) {
            throw new \RuntimeException(sprintf('Impossible de creer le dossier d upload: %s', $targetDirectory));
        }

        $originalFilename = pathinfo($uploadedFile->getClientOriginalName(), PATHINFO_FILENAME);
        $safeFilename = (string) $slugger->slug($originalFilename !== '' ? $originalFilename : 'fichier');
        $extension = $uploadedFile->guessExtension() ?: $uploadedFile->getClientOriginalExtension() ?: 'bin';
        $newFilename = sprintf('%s-%s.%s', $safeFilename, uniqid('', true), strtolower($extension));

        $uploadedFile->move($targetDirectory, $newFilename);

        return sprintf('tunivoyages_uploads/%s/%s', $normalizedFolder, $newFilename);
    }
}
