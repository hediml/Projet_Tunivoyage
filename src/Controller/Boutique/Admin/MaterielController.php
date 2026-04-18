<?php

namespace App\Controller\Boutique\Admin;

<<<<<<< HEAD
use App\Controller\Shared\SessionAccessControllerTrait;
=======
use App\Controller\Shared\LegacySessionControllerTrait;
>>>>>>> origin/HEDI_WEB1
use App\Entity\Boutique\Materiel;
use App\Form\Boutique\MaterielType;
use App\Repository\Boutique\CategorieRepository;
use App\Repository\Boutique\MaterielRepository;
<<<<<<< HEAD
=======
use App\Security\LegacySessionAuth;
>>>>>>> origin/HEDI_WEB1
use App\Service\Shared\UploadStorage;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\String\Slugger\SluggerInterface;

#[Route('/admin/boutique/materiels')]
final class MaterielController extends AbstractController
{
<<<<<<< HEAD
    use SessionAccessControllerTrait;
=======
    use LegacySessionControllerTrait;
>>>>>>> origin/HEDI_WEB1

    #[Route('', name: 'app_boutique_admin_product_index', methods: ['GET'])]
    public function index(
        Request $request,
        MaterielRepository $materielRepository,
<<<<<<< HEAD
        CategorieRepository $categorieRepository
    ): Response {
        if ($response = $this->requireAdmin($request)) {
=======
        CategorieRepository $categorieRepository,
        LegacySessionAuth $legacyAuth,
    ): Response {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
>>>>>>> origin/HEDI_WEB1
            return $response;
        }

        $search = trim((string) $request->query->get('search', ''));
        $categoryId = $this->parsePositiveIntQueryValue($request->query->get('category'));
        $categorie = $categoryId > 0 ? $categorieRepository->find($categoryId) : null;

        return $this->render('boutique/admin/materiels/index.html.twig', [
            'products' => $materielRepository->findByFilters($search ?: null, $categorie),
            'categories' => $categorieRepository->findAllAlphabetical(),
            'filters' => [
                'search' => $search,
                'category' => $categoryId,
            ],
        ]);
    }

    #[Route('/new', name: 'app_boutique_admin_product_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
<<<<<<< HEAD
        UploadStorage $uploadStorage,
        SluggerInterface $slugger,
    ): Response {
        if ($response = $this->requireAdmin($request)) {
=======
        LegacySessionAuth $legacyAuth,
        UploadStorage $uploadStorage,
        SluggerInterface $slugger,
    ): Response {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
>>>>>>> origin/HEDI_WEB1
            return $response;
        }

        $materiel = new Materiel();
<<<<<<< HEAD
        $materiel->setIdUser($this->getAuthenticatedUser()?->getId());
=======
        $materiel->setIdUser($legacyAuth->getUserId());
>>>>>>> origin/HEDI_WEB1
        $form = $this->createForm(MaterielType::class, $materiel);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->handleImage($form->get('imageFile')->getData(), $materiel, $uploadStorage, $slugger);
            $entityManager->persist($materiel);
            $entityManager->flush();
            $this->addFlash('success', 'Materiel ajoute avec succes.');

            return $this->redirectToRoute('app_boutique_admin_product_index');
        }

        return $this->render('boutique/admin/materiels/new.html.twig', [
            'form' => $form,
            'product' => $materiel,
        ]);
    }

    #[Route('/{id}', name: 'app_boutique_admin_product_show', methods: ['GET'])]
<<<<<<< HEAD
    public function show(
        Request $request,
        Materiel $materiel
    ): Response
    {
        if ($response = $this->requireAdmin($request)) {
=======
    public function show(Request $request, Materiel $materiel, LegacySessionAuth $legacyAuth): Response
    {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
>>>>>>> origin/HEDI_WEB1
            return $response;
        }

        return $this->render('boutique/admin/materiels/show.html.twig', [
            'product' => $materiel,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_boutique_admin_product_edit', methods: ['GET', 'POST'])]
    public function edit(
        Request $request,
        Materiel $materiel,
        EntityManagerInterface $entityManager,
<<<<<<< HEAD
        UploadStorage $uploadStorage,
        SluggerInterface $slugger,
    ): Response {
        if ($response = $this->requireAdmin($request)) {
=======
        LegacySessionAuth $legacyAuth,
        UploadStorage $uploadStorage,
        SluggerInterface $slugger,
    ): Response {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
>>>>>>> origin/HEDI_WEB1
            return $response;
        }

        $form = $this->createForm(MaterielType::class, $materiel);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->handleImage($form->get('imageFile')->getData(), $materiel, $uploadStorage, $slugger);
            if (!$materiel->getIdUser()) {
<<<<<<< HEAD
                $materiel->setIdUser($this->getAuthenticatedUser()?->getId());
=======
                $materiel->setIdUser($legacyAuth->getUserId());
>>>>>>> origin/HEDI_WEB1
            }
            $entityManager->flush();
            $this->addFlash('success', 'Materiel modifie avec succes.');

            return $this->redirectToRoute('app_boutique_admin_product_index');
        }

        return $this->render('boutique/admin/materiels/edit.html.twig', [
            'form' => $form,
            'product' => $materiel,
        ]);
    }

    #[Route('/{id}', name: 'app_boutique_admin_product_delete', methods: ['POST'])]
    public function delete(
        Request $request,
        Materiel $materiel,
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

        if ($this->isCsrfTokenValid('delete_boutique_product', (string) $request->request->get('_token'))) {
            try {
                $entityManager->remove($materiel);
                $entityManager->flush();
                $this->addFlash('success', 'Materiel supprime avec succes.');
            } catch (\Throwable) {
                $this->addFlash('error', 'Ce materiel est lie a des commandes et ne peut pas etre supprime.');
            }
        }

        return $this->redirectToRoute('app_boutique_admin_product_index');
    }

    private function handleImage(
        mixed $uploadedFile,
        Materiel $materiel,
        UploadStorage $uploadStorage,
        SluggerInterface $slugger,
    ): void {
        if ($uploadedFile instanceof UploadedFile) {
            $materiel->setImage($uploadStorage->storeUploadedFile($uploadedFile, 'boutique', $slugger));

            return;
        }

        $image = trim((string) $materiel->getImage());
        if ($image !== '') {
            $materiel->setImage($image);
        }
    }

    private function parsePositiveIntQueryValue(mixed $value): int
    {
        if (!is_scalar($value) && null !== $value) {
            return 0;
        }

        $filtered = filter_var(
            (string) ($value ?? ''),
            FILTER_VALIDATE_INT,
            [
                'flags' => FILTER_NULL_ON_FAILURE,
                'options' => ['min_range' => 1],
            ]
        );

        return is_int($filtered) ? $filtered : 0;
    }
}
