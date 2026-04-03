<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(): Response
    {
        if ($this->getUser()) {
            if ($this->isGranted('ROLE_ADMIN')) {
                // LIGNE MODIFIÉE : redirige vers le dashboard admin
                return $this->redirectToRoute('app_admin_dashboard');
            }
            // LIGNE MODIFIÉE : redirige vers le dashboard client
            return $this->redirectToRoute('app_client_dashboard');
        }

        return $this->redirectToRoute('app_login');
    }
}