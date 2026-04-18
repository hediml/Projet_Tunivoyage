<?php

namespace App\Controller\Boutique\Admin;

<<<<<<< HEAD
use App\Controller\Shared\SessionAccessControllerTrait;
use App\Entity\Boutique\Commande;
use App\Form\Boutique\CommandeType;
use App\Repository\Boutique\CommandeRepository;
=======
use App\Controller\Shared\LegacySessionControllerTrait;
use App\Entity\Boutique\Commande;
use App\Form\Boutique\CommandeType;
use App\Repository\Boutique\CommandeRepository;
use App\Security\LegacySessionAuth;
>>>>>>> origin/HEDI_WEB1
use App\Service\Boutique\CommandeStockManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/boutique/commandes')]
final class CommandeController extends AbstractController
{
<<<<<<< HEAD
    use SessionAccessControllerTrait;

    #[Route('', name: 'app_boutique_admin_order_index', methods: ['GET'])]
    public function index(
        Request $request,
        CommandeRepository $commandeRepository
    ): Response
    {
        if ($response = $this->requireAdmin($request)) {
=======
    use LegacySessionControllerTrait;

    #[Route('', name: 'app_boutique_admin_order_index', methods: ['GET'])]
    public function index(Request $request, CommandeRepository $commandeRepository, LegacySessionAuth $legacyAuth): Response
    {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
>>>>>>> origin/HEDI_WEB1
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

    #[Route('/{id}', name: 'app_boutique_admin_order_show', methods: ['GET'])]
<<<<<<< HEAD
    public function show(
        Request $request,
        Commande $commande
    ): Response
    {
        if ($response = $this->requireAdmin($request)) {
=======
    public function show(Request $request, Commande $commande, LegacySessionAuth $legacyAuth): Response
    {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
>>>>>>> origin/HEDI_WEB1
            return $response;
        }

        return $this->render('boutique/admin/commandes/show.html.twig', [
            'order' => $commande,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_boutique_admin_order_edit', methods: ['GET', 'POST'])]
    public function edit(
        Request $request,
        Commande $commande,
        EntityManagerInterface $entityManager,
<<<<<<< HEAD
        CommandeStockManager $commandeStockManager,
    ): Response {
        if ($response = $this->requireAdmin($request)) {
=======
        LegacySessionAuth $legacyAuth,
        CommandeStockManager $commandeStockManager,
    ): Response {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
>>>>>>> origin/HEDI_WEB1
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
<<<<<<< HEAD
        CommandeStockManager $commandeStockManager,
    ): Response {
        if ($response = $this->requireAdmin($request)) {
=======
        LegacySessionAuth $legacyAuth,
        CommandeStockManager $commandeStockManager,
    ): Response {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
>>>>>>> origin/HEDI_WEB1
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
}
