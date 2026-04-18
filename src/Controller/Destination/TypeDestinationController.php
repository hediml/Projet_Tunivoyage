<?php

namespace App\Controller\Destination;

<<<<<<< HEAD
use App\Entity\Destination\TypeDestination;
use App\Form\TypeDestinationType;
use App\Repository\TypeDestinationRepository;
=======
use App\Controller\Shared\LegacySessionControllerTrait;
use App\Entity\TypeDestination;
use App\Form\TypeDestinationType;
use App\Repository\TypeDestinationRepository;
use App\Security\LegacySessionAuth;
>>>>>>> origin/HEDI_WEB1
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/type-destination')]
final class TypeDestinationController extends AbstractController
{
<<<<<<< HEAD
    #[Route('', name: 'app_type_destination_index', methods: ['GET'])]
    public function index(TypeDestinationRepository $typeDestinationRepository): Response
    {
        return $this->render('type_destination/index.html.twig', [
=======
    use LegacySessionControllerTrait;

    #[Route('', name: 'app_type_destination_index', methods: ['GET'])]
    public function index(Request $request, TypeDestinationRepository $typeDestinationRepository, LegacySessionAuth $legacyAuth): Response
    {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
            return $response;
        }

        return $this->render('destination/type/index.html.twig', [
>>>>>>> origin/HEDI_WEB1
            'type_destinations' => $typeDestinationRepository->findBy([], ['nom' => 'ASC']),
        ]);
    }

    #[Route('/new', name: 'app_type_destination_new', methods: ['GET', 'POST'])]
<<<<<<< HEAD
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
=======
    public function new(Request $request, EntityManagerInterface $entityManager, LegacySessionAuth $legacyAuth): Response
    {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
            return $response;
        }

>>>>>>> origin/HEDI_WEB1
        $typeDestination = new TypeDestination();
        $form = $this->createForm(TypeDestinationType::class, $typeDestination);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($typeDestination);
            $entityManager->flush();
            $this->addFlash('success', 'Type de destination ajoute avec succes.');

            return $this->redirectToRoute('app_type_destination_index');
        }

<<<<<<< HEAD
        return $this->render('type_destination/new.html.twig', [
=======
        return $this->render('destination/type/new.html.twig', [
>>>>>>> origin/HEDI_WEB1
            'form' => $form,
            'type_destination' => $typeDestination,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_type_destination_edit', methods: ['GET', 'POST'])]
    public function edit(
        Request $request,
        TypeDestination $typeDestination,
<<<<<<< HEAD
        EntityManagerInterface $entityManager
    ): Response {
=======
        EntityManagerInterface $entityManager,
        LegacySessionAuth $legacyAuth,
    ): Response {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
            return $response;
        }

>>>>>>> origin/HEDI_WEB1
        $form = $this->createForm(TypeDestinationType::class, $typeDestination);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'Type de destination modifie avec succes.');

            return $this->redirectToRoute('app_type_destination_index');
        }

<<<<<<< HEAD
        return $this->render('type_destination/edit.html.twig', [
=======
        return $this->render('destination/type/edit.html.twig', [
>>>>>>> origin/HEDI_WEB1
            'form' => $form,
            'type_destination' => $typeDestination,
        ]);
    }

    #[Route('/{id}', name: 'app_type_destination_delete', methods: ['POST'])]
    public function delete(
        Request $request,
        TypeDestination $typeDestination,
<<<<<<< HEAD
        EntityManagerInterface $entityManager
    ): Response {
        if ($this->isCsrfTokenValid('delete_type_destination_' . $typeDestination->getId(), (string) $request->request->get('_token'))) {
=======
        EntityManagerInterface $entityManager,
        LegacySessionAuth $legacyAuth,
    ): Response {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
            return $response;
        }

        if ($this->isCsrfTokenValid('delete_type_destination', (string) $request->request->get('_token'))) {
>>>>>>> origin/HEDI_WEB1
            $entityManager->remove($typeDestination);
            $entityManager->flush();
            $this->addFlash('success', 'Type de destination supprime avec succes.');
        }

        return $this->redirectToRoute('app_type_destination_index');
    }
}
