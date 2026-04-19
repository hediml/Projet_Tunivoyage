<?php

namespace App\Controller\Destination;

use App\Entity\Destination\TypeDestination;
use App\Form\TypeDestinationType;
use App\Repository\TypeDestinationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/type-destination')]
final class TypeDestinationController extends AbstractController
{
    #[Route('', name: 'app_type_destination_index', methods: ['GET'])]
    public function index(TypeDestinationRepository $typeDestinationRepository): Response
    {
        return $this->render('type_destination/index.html.twig', [
            'type_destinations' => $typeDestinationRepository->findBy([], ['nom' => 'ASC']),
        ]);
    }

    #[Route('/new', name: 'app_type_destination_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $typeDestination = new TypeDestination();
        $form = $this->createForm(TypeDestinationType::class, $typeDestination);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($typeDestination);
            $entityManager->flush();
            $this->addFlash('success', 'Type de destination ajoute avec succes.');

            return $this->redirectToRoute('app_type_destination_index');
        }

        return $this->render('type_destination/new.html.twig', [
            'form' => $form,
            'type_destination' => $typeDestination,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_type_destination_edit', methods: ['GET', 'POST'])]
    public function edit(
        Request $request,
        TypeDestination $typeDestination,
        EntityManagerInterface $entityManager
    ): Response {
        $form = $this->createForm(TypeDestinationType::class, $typeDestination);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'Type de destination modifie avec succes.');

            return $this->redirectToRoute('app_type_destination_index');
        }

        return $this->render('type_destination/edit.html.twig', [
            'form' => $form,
            'type_destination' => $typeDestination,
        ]);
    }

    #[Route('/{id}', name: 'app_type_destination_delete', methods: ['POST'])]
    public function delete(
        Request $request,
        TypeDestination $typeDestination,
        EntityManagerInterface $entityManager
    ): Response {
        if ($this->isCsrfTokenValid('delete_type_destination_' . $typeDestination->getId(), (string) $request->request->get('_token'))) {
            $entityManager->remove($typeDestination);
            $entityManager->flush();
            $this->addFlash('success', 'Type de destination supprime avec succes.');
        }

        return $this->redirectToRoute('app_type_destination_index');
    }
}
