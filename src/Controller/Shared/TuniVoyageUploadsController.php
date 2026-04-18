<?php

namespace App\Controller\Shared;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\Mime\MimeTypes;
use Symfony\Component\Routing\Attribute\Route;

final class TuniVoyageUploadsController extends AbstractController
{
    public function __construct(
        private readonly KernelInterface $kernel,
    ) {
    }

    #[Route('/tunivoyages_uploads/{path}', name: 'app_tunivoyages_uploads', requirements: ['path' => '.+'], methods: ['GET'])]
    #[Route('/tunivoyage_uploads/{path}', name: 'app_tunivoyage_uploads_legacy', requirements: ['path' => '.+'], methods: ['GET'])]
    public function serve(string $path): BinaryFileResponse
    {
        $relativePath = ltrim(str_replace('\\', '/', $path), '/');
        if ($relativePath === '' || str_contains($relativePath, '..') || str_contains($relativePath, "\0")) {
            throw $this->createNotFoundException('Fichier introuvable.');
        }

        foreach ($this->resolveSearchRoots() as $root) {
            $candidate = rtrim($root, '/').'/'.$relativePath;
            if (!is_file($candidate)) {
                continue;
            }

            $response = new BinaryFileResponse($candidate);
            $mimeType = MimeTypes::getDefault()->guessMimeType($candidate);
            if (is_string($mimeType) && $mimeType !== '') {
                $response->headers->set('Content-Type', $mimeType);
            }

            $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_INLINE, basename($candidate));
            $response->setPublic();
            $response->setMaxAge(86400);
            $response->setAutoEtag();
            $response->setAutoLastModified();

            return $response;
        }

        throw $this->createNotFoundException('Fichier introuvable.');
    }

    /**
     * @return string[]
     */
    private function resolveSearchRoots(): array
    {
        $configured = $_ENV['TUNIVOYAGE_BOUTIQUE_UPLOAD_DIR']
            ?? $_SERVER['TUNIVOYAGE_BOUTIQUE_UPLOAD_DIR']
            ?? getenv('TUNIVOYAGE_BOUTIQUE_UPLOAD_DIR');
        $preferredRoot = trim((string) ($configured ?: 'C:/xampp/htdocs/tunivoyages_uploads'));

        if (!str_starts_with($preferredRoot, '/') && !preg_match('/^[A-Za-z]:[\\\\\\/]/', $preferredRoot)) {
            $preferredRoot = $this->kernel->getProjectDir().'/'.$preferredRoot;
        }

        $roots = [
            $preferredRoot,
            'C:/xampp/htdocs/tunivoyages_uploads',
            'C:/xampp/htdocs/tunivoyage_uploads',
            $this->kernel->getProjectDir().'/public/uploads',
        ];

        $normalizedRoots = [];
        foreach ($roots as $root) {
            $normalized = rtrim(str_replace('\\', '/', trim((string) $root)), '/');
            if ($normalized === '' || in_array($normalized, $normalizedRoots, true)) {
                continue;
            }
            $normalizedRoots[] = $normalized;
        }

        return $normalizedRoots;
    }
}
