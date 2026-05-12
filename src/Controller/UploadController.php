<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class UploadController extends AbstractController
{
    /**
     * @Route("/tunivoyage_uploads/{path}", name="app_upload_file", requirements={"path"=".*"})
     */
    public function serveFile(string $path): Response
    {
        // Sécurité : vérifier que le chemin ne contient pas de caractères dangereux
        $path = preg_replace('/\.\./', '', $path);
        $path = preg_replace('/[\/\\\\]/', DIRECTORY_SEPARATOR, $path);
        
        // Construire le chemin complet vers le fichier
        $projectDir = $this->getParameter('kernel.project_dir');
        $filePath = $projectDir . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'tunivoyage_uploads' . DIRECTORY_SEPARATOR . $path;
        
        // Vérifier que le fichier existe
        if (!file_exists($filePath) || !is_file($filePath)) {
            throw $this->createNotFoundException('Fichier non trouvé');
        }
        
        // Vérifier que le fichier est dans le bon dossier (sécurité)
        $realBasePath = realpath($projectDir . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'tunivoyage_uploads');
        $realFilePath = realpath($filePath);
        
        if ($realFilePath === false || strpos($realFilePath, $realBasePath) !== 0) {
            throw $this->createAccessDeniedException('Accès non autorisé');
        }
        
        // Servir le fichier
        return new BinaryFileResponse($filePath);
    }
}
