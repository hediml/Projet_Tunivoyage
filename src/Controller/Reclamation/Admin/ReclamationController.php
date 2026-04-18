<?php

namespace App\Controller\Reclamation\Admin;

<<<<<<< HEAD
use App\Controller\Shared\SessionAccessControllerTrait;
use App\Entity\Reclamation\Reclamation;
use App\Form\Reclamation\ReclamationType;
use App\Repository\Reclamation\ReclamationRepository;
=======
use App\Controller\Shared\LegacySessionControllerTrait;
use App\Entity\Reclamation\Reclamation;
use App\Form\Reclamation\ReclamationType;
use App\Repository\Reclamation\ReclamationRepository;
use App\Security\LegacySessionAuth;
>>>>>>> origin/HEDI_WEB1
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/reclamations')]
final class ReclamationController extends AbstractController
{
<<<<<<< HEAD
    use SessionAccessControllerTrait;
=======
    use LegacySessionControllerTrait;
>>>>>>> origin/HEDI_WEB1

    #[Route('', name: 'app_reclamation_admin_index', methods: ['GET'])]
    public function index(
        Request $request,
<<<<<<< HEAD
        ReclamationRepository $reclamationRepository
    ): Response {
        if ($response = $this->requireAdmin($request)) {
=======
        ReclamationRepository $reclamationRepository,
        LegacySessionAuth $legacyAuth,
    ): Response {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
>>>>>>> origin/HEDI_WEB1
            return $response;
        }

        $status = trim((string) $request->query->get('status', ''));
        $type = trim((string) $request->query->get('type', ''));

        return $this->render('reclamation/admin/index.html.twig', [
            'reclamations' => $reclamationRepository->findForAdmin($status ?: null, $type ?: null),
            'statuses' => Reclamation::STATUTS,
            'types' => Reclamation::TYPES,
            'filters' => [
                'status' => $status,
                'type' => $type,
            ],
        ]);
    }

    #[Route('/{id}', name: 'app_reclamation_admin_show', methods: ['GET'], requirements: ['id' => '\d+'])]
<<<<<<< HEAD
    public function show(
        Request $request,
        Reclamation $reclamation
    ): Response
    {
        if ($response = $this->requireAdmin($request)) {
=======
    public function show(Request $request, Reclamation $reclamation, LegacySessionAuth $legacyAuth): Response
    {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
>>>>>>> origin/HEDI_WEB1
            return $response;
        }

        return $this->render('reclamation/admin/show.html.twig', [
            'reclamation' => $reclamation,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_reclamation_admin_edit', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function edit(
        Request $request,
        Reclamation $reclamation,
<<<<<<< HEAD
        EntityManagerInterface $entityManager
    ): Response {
        if ($response = $this->requireAdmin($request)) {
=======
        EntityManagerInterface $entityManager,
        LegacySessionAuth $legacyAuth,
    ): Response {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
>>>>>>> origin/HEDI_WEB1
            return $response;
        }

        $form = $this->createForm(ReclamationType::class, $reclamation, [
            'admin_mode' => true,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'Reclamation mise a jour avec succes.');

            return $this->redirectToRoute('app_reclamation_admin_show', ['id' => $reclamation->getId()]);
        }

        return $this->render('reclamation/admin/edit.html.twig', [
            'form' => $form,
            'reclamation' => $reclamation,
        ]);
    }

    #[Route('/{id}', name: 'app_reclamation_admin_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(
        Request $request,
        Reclamation $reclamation,
<<<<<<< HEAD
        EntityManagerInterface $entityManager
    ): Response {
        if ($response = $this->requireAdmin($request)) {
=======
        EntityManagerInterface $entityManager,
        LegacySessionAuth $legacyAuth,
    ): Response {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
>>>>>>> origin/HEDI_WEB1
            return $response;
        }

        if ($this->isCsrfTokenValid('delete_admin_reclamation', (string) $request->request->get('_token'))) {
            $entityManager->remove($reclamation);
            $entityManager->flush();
            $this->addFlash('success', 'Reclamation supprimee avec succes.');
        }

        return $this->redirectToRoute('app_reclamation_admin_index');
    }
}
