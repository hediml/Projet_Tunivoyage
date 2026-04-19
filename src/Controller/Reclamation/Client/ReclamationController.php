<?php

namespace App\Controller\Reclamation\Client;

use App\Controller\Shared\SessionAccessControllerTrait;
use App\Entity\Reclamation\Reclamation;
use App\Entity\Utilisateur\User;
use App\Form\Reclamation\ReclamationType;
use App\Repository\Reclamation\ReclamationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/reclamations')]
final class ReclamationController extends AbstractController
{
    use SessionAccessControllerTrait;

    #[Route('', name: 'app_reclamation_client_index', methods: ['GET'])]
    public function index(
        Request $request,
        ReclamationRepository $reclamationRepository
    ): Response {
        if ($response = $this->requireLogin($request)) {
            return $response;
        }

        $user = $this->getAuthenticatedUser();
        if (!$user instanceof User) {
            return $this->redirectToRoute('app_login', ['redirect' => $request->getRequestUri()]);
        }

        return $this->render('reclamation/client/index.html.twig', [
            'reclamations' => $reclamationRepository->findForUser($user),
        ]);
    }

    #[Route('/new', name: 'app_reclamation_client_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        if ($response = $this->requireLogin($request)) {
            return $response;
        }

        $user = $this->getAuthenticatedUser();
        if (!$user instanceof User) {
            return $this->redirectToRoute('app_login', ['redirect' => $request->getRequestUri()]);
        }

        $reclamation = new Reclamation();
        $reclamation->setNomClient((string) $user->getUsername());
        $reclamation->setEmailClient((string) $user->getEmail());
        $reclamation->setUser($user);

        $form = $this->createForm(ReclamationType::class, $reclamation);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $reclamation->setUser($user);
            $reclamation->setDateEnvoi(new \DateTime());
            $entityManager->persist($reclamation);
            $entityManager->flush();
            $this->addFlash('success', 'Reclamation envoyee avec succes.');

            return $this->redirectToRoute('app_reclamation_client_index');
        }

        return $this->render('reclamation/client/new.html.twig', [
            'form' => $form,
            'reclamation' => $reclamation,
        ]);
    }

    #[Route('/{id}', name: 'app_reclamation_client_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(
        Request $request,
        Reclamation $reclamation
    ): Response {
        if ($response = $this->requireLogin($request)) {
            return $response;
        }

        $user = $this->getAuthenticatedUser();
        if (!$user instanceof User || !$this->isOwnedByUser($reclamation, $user)) {
            $this->addFlash('error', 'Cette reclamation ne vous appartient pas.');

            return $this->redirectToRoute('app_reclamation_client_index');
        }

        return $this->render('reclamation/client/show.html.twig', [
            'reclamation' => $reclamation,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_reclamation_client_edit', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function edit(
        Request $request,
        Reclamation $reclamation,
        EntityManagerInterface $entityManager
    ): Response {
        if ($response = $this->requireLogin($request)) {
            return $response;
        }

        $user = $this->getAuthenticatedUser();
        if (!$user instanceof User || !$this->isOwnedByUser($reclamation, $user)) {
            $this->addFlash('error', 'Cette reclamation ne vous appartient pas.');

            return $this->redirectToRoute('app_reclamation_client_index');
        }

        $form = $this->createForm(ReclamationType::class, $reclamation);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'Reclamation mise a jour avec succes.');

            return $this->redirectToRoute('app_reclamation_client_show', ['id' => $reclamation->getId()]);
        }

        return $this->render('reclamation/client/edit.html.twig', [
            'form' => $form,
            'reclamation' => $reclamation,
        ]);
    }

    #[Route('/{id}', name: 'app_reclamation_client_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(
        Request $request,
        Reclamation $reclamation,
        EntityManagerInterface $entityManager
    ): Response {
        if ($response = $this->requireLogin($request)) {
            return $response;
        }

        $user = $this->getAuthenticatedUser();
        if (!$user instanceof User || !$this->isOwnedByUser($reclamation, $user)) {
            $this->addFlash('error', 'Cette reclamation ne vous appartient pas.');

            return $this->redirectToRoute('app_reclamation_client_index');
        }

        if ($this->isCsrfTokenValid('delete_reclamation', (string) $request->request->get('_token'))) {
            $entityManager->remove($reclamation);
            $entityManager->flush();
            $this->addFlash('success', 'Reclamation supprimee avec succes.');
        }

        return $this->redirectToRoute('app_reclamation_client_index');
    }

    private function isOwnedByUser(Reclamation $reclamation, User $user): bool
    {
        if ($reclamation->getUser() instanceof User) {
            return $reclamation->getUser()->getId() === $user->getId();
        }

        return strtolower((string) $reclamation->getEmailClient()) === strtolower((string) $user->getEmail());
    }
}
