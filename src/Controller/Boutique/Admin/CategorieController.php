<?php

namespace App\Controller\Boutique\Admin;

<<<<<<< HEAD
use App\Controller\Shared\SessionAccessControllerTrait;
use App\Entity\Boutique\Categorie;
use App\Form\Boutique\CategorieType;
use App\Repository\Boutique\CategorieRepository;
=======
use App\Controller\Shared\LegacySessionControllerTrait;
use App\Entity\Boutique\Categorie;
use App\Form\Boutique\CategorieType;
use App\Repository\Boutique\CategorieRepository;
use App\Security\LegacySessionAuth;
>>>>>>> origin/HEDI_WEB1
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/boutique/categories')]
final class CategorieController extends AbstractController
{
<<<<<<< HEAD
    use SessionAccessControllerTrait;

    #[Route('', name: 'app_boutique_admin_category_index', methods: ['GET'])]
    public function index(
        Request $request,
        CategorieRepository $categorieRepository
    ): Response
    {
        if ($response = $this->requireAdmin($request)) {
=======
    use LegacySessionControllerTrait;

    #[Route('', name: 'app_boutique_admin_category_index', methods: ['GET'])]
    public function index(Request $request, CategorieRepository $categorieRepository, LegacySessionAuth $legacyAuth): Response
    {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
>>>>>>> origin/HEDI_WEB1
            return $response;
        }

        return $this->render('boutique/admin/categories/index.html.twig', [
            'categories' => $categorieRepository->findAllAlphabetical(),
        ]);
    }

    #[Route('/new', name: 'app_boutique_admin_category_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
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

        $categorie = new Categorie();
        $form = $this->createForm(CategorieType::class, $categorie);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($categorie);
            $entityManager->flush();
            $this->addFlash('success', 'Categorie ajoutee avec succes.');

            return $this->redirectToRoute('app_boutique_admin_category_index');
        }

        return $this->render('boutique/admin/categories/new.html.twig', [
            'form' => $form,
            'category' => $categorie,
        ]);
    }

    #[Route('/{id}', name: 'app_boutique_admin_category_show', methods: ['GET'])]
<<<<<<< HEAD
    public function show(
        Request $request,
        Categorie $categorie
    ): Response
    {
        if ($response = $this->requireAdmin($request)) {
=======
    public function show(Request $request, Categorie $categorie, LegacySessionAuth $legacyAuth): Response
    {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
>>>>>>> origin/HEDI_WEB1
            return $response;
        }

        return $this->render('boutique/admin/categories/show.html.twig', [
            'category' => $categorie,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_boutique_admin_category_edit', methods: ['GET', 'POST'])]
    public function edit(
        Request $request,
        Categorie $categorie,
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

        $form = $this->createForm(CategorieType::class, $categorie);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'Categorie modifiee avec succes.');

            return $this->redirectToRoute('app_boutique_admin_category_index');
        }

        return $this->render('boutique/admin/categories/edit.html.twig', [
            'form' => $form,
            'category' => $categorie,
        ]);
    }

    #[Route('/{id}', name: 'app_boutique_admin_category_delete', methods: ['POST'])]
    public function delete(
        Request $request,
        Categorie $categorie,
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

        if ($this->isCsrfTokenValid('delete_boutique_category', (string) $request->request->get('_token'))) {
            try {
                $entityManager->remove($categorie);
                $entityManager->flush();
                $this->addFlash('success', 'Categorie supprimee avec succes.');
            } catch (\Throwable) {
                $this->addFlash('error', 'Cette categorie est encore liee a des materiels et ne peut pas etre supprimee.');
            }
        }

        return $this->redirectToRoute('app_boutique_admin_category_index');
    }
}
