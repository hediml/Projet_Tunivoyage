<?php

namespace App\Controller\Boutique\Admin;

use App\Controller\Shared\LegacySessionControllerTrait;
use App\Entity\Boutique\Commande;
use App\Form\Boutique\CommandeType;
use App\Repository\Boutique\CommandeRepository;
use App\Security\LegacySessionAuth;
use App\Service\Boutique\CommandeStockManager;
use App\Service\Boutique\OrderPdfGenerator;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/boutique/commandes')]
final class CommandeController extends AbstractController
{
    use LegacySessionControllerTrait;

    #[Route('', name: 'app_boutique_admin_order_index', methods: ['GET'])]
    public function index(Request $request, CommandeRepository $commandeRepository, LegacySessionAuth $legacyAuth): Response
    {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
            return $response;
        }

        $status = trim((string) $request->query->get('status', ''));
        $search = trim((string) $request->query->get('search', ''));

        return $this->render('boutique/admin/commandes/index.html.twig', [
            'orders' => $commandeRepository->findForAdmin($status ?: null, $search ?: null),
            'statuses' => Commande::STATUTS,
            'filters' => [
                'status' => $status,
                'search' => $search,
            ],
        ]);
    }

    #[Route('/dashboard', name: 'app_boutique_admin_order_dashboard', methods: ['GET'])]
    public function dashboard(Request $request, CommandeRepository $commandeRepository, LegacySessionAuth $legacyAuth): Response
    {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
            return $response;
        }

        return $this->render('boutique/admin/commandes/dashboard.html.twig', [
            'dashboard_data' => $this->buildDashboardData($commandeRepository),
        ]);
    }

    #[Route('/dashboard/data', name: 'app_boutique_admin_order_dashboard_data', methods: ['GET'])]
    public function dashboardData(Request $request, CommandeRepository $commandeRepository, LegacySessionAuth $legacyAuth): JsonResponse
    {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
            return $this->json(['error' => 'Unauthorized'], Response::HTTP_UNAUTHORIZED);
        }

        return $this->json($this->buildDashboardData($commandeRepository));
    }

    #[Route('/{id}', name: 'app_boutique_admin_order_show', methods: ['GET'])]
    public function show(Request $request, Commande $commande, LegacySessionAuth $legacyAuth): Response
    {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
            return $response;
        }

        return $this->render('boutique/admin/commandes/show.html.twig', [
            'order' => $commande,
        ]);
    }

    #[Route('/{id}/pdf', name: 'app_boutique_admin_order_pdf', methods: ['GET'])]
    public function pdf(
        Request $request,
        Commande $commande,
        LegacySessionAuth $legacyAuth,
        OrderPdfGenerator $orderPdfGenerator,
    ): Response {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
            return $response;
        }

        return new Response(
            $orderPdfGenerator->generate($commande),
            Response::HTTP_OK,
            [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => (new ResponseHeaderBag())->makeDisposition(
                    ResponseHeaderBag::DISPOSITION_ATTACHMENT,
                    $orderPdfGenerator->buildFilename($commande)
                ),
            ]
        );
    }

    #[Route('/{id}/edit', name: 'app_boutique_admin_order_edit', methods: ['GET', 'POST'])]
    public function edit(
        Request $request,
        Commande $commande,
        EntityManagerInterface $entityManager,
        LegacySessionAuth $legacyAuth,
        CommandeStockManager $commandeStockManager,
    ): Response {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
            return $response;
        }

        $previousStatus = $commande->getStatut();
        $form = $this->createForm(CommandeType::class, $commande, [
            'show_status' => true,
            'include_quantity' => false,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $commandeStockManager->syncForStatusChange($commande, $previousStatus);
                $commande->recalculateTotals();
                $entityManager->flush();
                $this->addFlash('success', 'Commande mise a jour avec succes.');

                return $this->redirectToRoute('app_boutique_admin_order_show', ['id' => $commande->getId()]);
            } catch (\RuntimeException $exception) {
                $form->addError(new FormError($exception->getMessage()));
            }
        }

        return $this->render('boutique/admin/commandes/edit.html.twig', [
            'form' => $form,
            'order' => $commande,
        ]);
    }

    #[Route('/{id}', name: 'app_boutique_admin_order_delete', methods: ['POST'])]
    public function delete(
        Request $request,
        Commande $commande,
        EntityManagerInterface $entityManager,
        LegacySessionAuth $legacyAuth,
        CommandeStockManager $commandeStockManager,
    ): Response {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
            return $response;
        }

        if ($this->isCsrfTokenValid('delete_boutique_order', (string) $request->request->get('_token'))) {
            if ($commandeStockManager->isStockReserved($commande->getStatut())) {
                $commandeStockManager->releaseForOrder($commande);
            }
            $entityManager->remove($commande);
            $entityManager->flush();
            $this->addFlash('success', 'Commande supprimee avec succes.');
        }

        return $this->redirectToRoute('app_boutique_admin_order_index');
    }

    /**
     * @return array{
     *     labels: array<int, string>,
     *     orders_by_month: array<int, int>,
     *     sales_by_month: array<int, float>,
     *     units_by_month: array<int, int>,
     *     top_products_labels: array<int, string>,
     *     top_products_quantities: array<int, int>,
     *     top_products_sales: array<int, float>,
     *     kpis: array{total_orders: int, total_sales: float, total_units: int}
     * }
     */
    private function buildDashboardData(CommandeRepository $commandeRepository): array
    {
        $monthlyRows = $commandeRepository->findMonthlySalesStats(6);
        $topProductsRows = $commandeRepository->findTopProductSales(6, 7);

        $labels = [];
        $ordersByMonth = [];
        $salesByMonth = [];
        $unitsByMonth = [];

        foreach ($monthlyRows as $row) {
            $labels[] = $this->formatMonthLabel($row['year_month']);
            $ordersByMonth[] = (int) $row['orders_count'];
            $salesByMonth[] = (float) $row['total_sales'];
            $unitsByMonth[] = (int) $row['units_sold'];
        }

        return [
            'labels' => $labels,
            'orders_by_month' => $ordersByMonth,
            'sales_by_month' => $salesByMonth,
            'units_by_month' => $unitsByMonth,
            'top_products_labels' => array_map(static fn (array $row): string => $row['product_name'], $topProductsRows),
            'top_products_quantities' => array_map(static fn (array $row): int => (int) $row['total_quantity'], $topProductsRows),
            'top_products_sales' => array_map(static fn (array $row): float => (float) $row['total_sales'], $topProductsRows),
            'kpis' => [
                'total_orders' => array_sum($ordersByMonth),
                'total_sales' => round(array_sum($salesByMonth), 2),
                'total_units' => array_sum($unitsByMonth),
            ],
        ];
    }

    private function formatMonthLabel(string $yearMonth): string
    {
        $date = \DateTimeImmutable::createFromFormat('Y-m', $yearMonth);
        if (!$date instanceof \DateTimeImmutable) {
            return $yearMonth;
        }

        $months = [
            1 => 'Jan', 2 => 'Fev', 3 => 'Mar', 4 => 'Avr', 5 => 'Mai', 6 => 'Jun',
            7 => 'Jul', 8 => 'Aou', 9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dec',
        ];

        return ($months[(int) $date->format('n')] ?? $date->format('m')).' '.$date->format('Y');
    }
}
