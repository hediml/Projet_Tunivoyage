<?php

namespace App\Controller\Destination;

use App\Entity\Destination;
use App\Controller\Shared\LegacySessionControllerTrait;
use App\Form\DestinationType;
use App\Repository\DestinationRepository;
use App\Repository\TypeDestinationRepository;
use App\Security\LegacySessionAuth;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\String\Slugger\SluggerInterface;

#[Route('/admin/destination')]
final class DestinationController extends AbstractController
{
    use LegacySessionControllerTrait;

    #[Route('', name: 'app_destination_index', methods: ['GET'])]
    public function index(
        Request $request,
        DestinationRepository $destinationRepository,
        TypeDestinationRepository $typeDestinationRepository,
        LegacySessionAuth $legacyAuth,
    ): Response
    {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
            return $response;
        }

        $search = trim((string) $request->query->get('search', ''));
        $region = trim((string) $request->query->get('region', ''));
        $difficulte = trim((string) $request->query->get('difficulte', ''));
        $rawTypeId = $request->query->get('type', '');
        $typeId = is_scalar($rawTypeId) && ctype_digit((string) $rawTypeId) ? (int) $rawTypeId : 0;
        $ville = trim((string) $request->query->get('ville', ''));
        $statut = trim((string) $request->query->get('statut', ''));
        $dateFrom = trim((string) $request->query->get('date_from', ''));
        $dateTo = trim((string) $request->query->get('date_to', ''));
        $noteMin = $request->query->get('note_min');
        $destinations = $destinationRepository->findByFilters(
            $search ?: null,
            $region ?: null,
            $difficulte ?: null,
            $typeId > 0 ? $typeId : null,
            $ville ?: null,
            $statut ?: null,
            $dateFrom ?: null,
            $dateTo ?: null,
            '' !== (string) $noteMin ? (float) $noteMin : null
        );

        if ($request->isXmlHttpRequest()) {
            return $this->render('destination/admin/_results.html.twig', [
                'destinations' => $destinations,
            ]);
        }

        return $this->render('destination/admin/index.html.twig', [
            'destinations' => $destinations,
            'filters' => [
                'search' => $search,
                'region' => $region,
                'difficulte' => $difficulte,
                'type' => $typeId,
                'ville' => $ville,
                'statut' => $statut,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'note_min' => (string) $noteMin,
            ],
            'regions' => $destinationRepository->findDistinctRegions(),
            'difficultes' => $destinationRepository->findDistinctDifficultes(),
            'statuts' => $destinationRepository->findDistinctStatuts(),
            'types' => $typeDestinationRepository->findBy([], ['nom' => 'ASC']),
        ]);
    }

    #[Route('/new', name: 'app_destination_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        SluggerInterface $slugger,
        TypeDestinationRepository $typeDestinationRepository,
        LegacySessionAuth $legacyAuth,
    ): Response {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
            return $response;
        }

        $destination = new Destination();
        if (null === $destination->getTypeDestination()) {
            $destination->setTypeDestination($typeDestinationRepository->findOneBy([], ['id' => 'ASC']));
        }
        $form = $this->createForm(DestinationType::class, $destination);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->handleImageUpload($form->get('imageFile')->getData(), $destination, $slugger);
            $entityManager->persist($destination);
            $entityManager->flush();
            $this->addFlash('success', 'Destination ajoutee avec succes.');

            return $this->redirectToRoute('app_destination_index');
        }

        return $this->render('destination/admin/new.html.twig', [
            'form' => $form,
            'destination' => $destination,
        ]);
    }

    #[Route('/{id}', name: 'app_destination_show', methods: ['GET'])]
    public function show(Request $request, Destination $destination, LegacySessionAuth $legacyAuth): Response
    {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
            return $response;
        }

        return $this->render('destination/admin/show.html.twig', [
            'destination' => $destination,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_destination_edit', methods: ['GET', 'POST'])]
    public function edit(
        Request $request,
        Destination $destination,
        EntityManagerInterface $entityManager,
        SluggerInterface $slugger,
        LegacySessionAuth $legacyAuth,
    ): Response {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
            return $response;
        }

        // Normalize legacy values before building the form so old records are preselected correctly.
        $destination
            ->setRegion($destination->getRegion())
            ->setDifficulte($destination->getDifficulte())
            ->setStatut($destination->getStatut());

        $form = $this->createForm(DestinationType::class, $destination);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->handleImageUpload($form->get('imageFile')->getData(), $destination, $slugger);
            $entityManager->flush();
            $this->addFlash('success', 'Destination modifiee avec succes.');

            return $this->redirectToRoute('app_destination_index');
        }

        return $this->render('destination/admin/edit.html.twig', [
            'form' => $form,
            'destination' => $destination,
        ]);
    }

    #[Route('/{id}', name: 'app_destination_delete', methods: ['POST'])]
    public function delete(
        Request $request,
        Destination $destination,
        EntityManagerInterface $entityManager,
        LegacySessionAuth $legacyAuth,
    ): Response {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
            return $response;
        }

        if ($this->isCsrfTokenValid('delete_destination', (string) $request->request->get('_token'))) {
            $destination->setStatut('Archive');
            $entityManager->flush();
            $this->addFlash('success', 'Destination supprimee avec succes. Elle ne sera plus visible au client.');
        }

        return $this->redirectToRoute('app_destination_index');
    }

    private function handleImageUpload(?UploadedFile $uploadedFile, Destination $destination, SluggerInterface $slugger): void
    {
        if (!$uploadedFile instanceof UploadedFile) {
            return;
        }

        $originalFilename = pathinfo($uploadedFile->getClientOriginalName(), PATHINFO_FILENAME);
        $safeFilename = (string) $slugger->slug($originalFilename);
        $extension = $uploadedFile->guessExtension() ?: 'bin';
        $newFilename = $safeFilename.'-'.uniqid('', true).'.'.$extension;
        $targetDirectory = $this->getParameter('kernel.project_dir').'/public/uploads/destinations';

        if (!is_dir($targetDirectory)) {
            mkdir($targetDirectory, 0777, true);
        }

        $uploadedFile->move($targetDirectory, $newFilename);
        $destination->setImage('/uploads/destinations/'.$newFilename);
    }
}
