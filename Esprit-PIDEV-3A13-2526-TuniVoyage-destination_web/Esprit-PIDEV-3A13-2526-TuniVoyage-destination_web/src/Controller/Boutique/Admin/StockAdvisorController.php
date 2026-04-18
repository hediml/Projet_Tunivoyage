<?php

namespace App\Controller\Boutique\Admin;

use App\Controller\Shared\LegacySessionControllerTrait;
use App\Security\LegacySessionAuth;
use App\Service\Boutique\AiStockAdvisor;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/boutique/stock-advisor')]
final class StockAdvisorController extends AbstractController
{
    use LegacySessionControllerTrait;

    public function __construct(
        private readonly AiStockAdvisor $aiStockAdvisor
    ) {
    }

    #[Route('', name: 'app_boutique_admin_stock_advisor', methods: ['GET'])]
    public function index(Request $request, LegacySessionAuth $legacyAuth): Response
    {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
            return $response;
        }

        $forceRefresh = $request->query->getBoolean('force', false);
        $analysis = $this->aiStockAdvisor->getAnalysis($forceRefresh);

        return $this->render('boutique/admin/stock_advisor.html.twig', [
            'analysis' => $analysis,
        ]);
    }

    #[Route('/refresh', name: 'app_boutique_admin_stock_advisor_refresh', methods: ['POST'])]
    public function refresh(Request $request, LegacySessionAuth $legacyAuth): Response
    {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
            return $response;
        }

        // Trigger refresh and redirect back
        $this->aiStockAdvisor->getAnalysis(true);
        $this->addFlash('success', 'Analyse IA rafraîchie avec succès.');

        return $this->redirectToRoute('app_boutique_admin_stock_advisor');
    }
}
