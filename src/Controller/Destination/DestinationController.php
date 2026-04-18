<?php

namespace App\Controller\Destination;

<<<<<<< HEAD
use App\Entity\Destination\Destination;
use App\Form\DestinationType;
use App\Repository\DestinationRepository;
use App\Repository\TypeDestinationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
=======
use App\Entity\Destination;
use App\Controller\Shared\LegacySessionControllerTrait;
use App\Form\DestinationType;
use App\Repository\DestinationRepository;
use App\Repository\TypeDestinationRepository;
use App\Security\LegacySessionAuth;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
>>>>>>> origin/HEDI_WEB1
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\String\Slugger\SluggerInterface;

#[Route('/admin/destination')]
final class DestinationController extends AbstractController
{
<<<<<<< HEAD
=======
    use LegacySessionControllerTrait;

>>>>>>> origin/HEDI_WEB1
    #[Route('', name: 'app_destination_index', methods: ['GET'])]
    public function index(
        Request $request,
        DestinationRepository $destinationRepository,
<<<<<<< HEAD
        TypeDestinationRepository $typeDestinationRepository
    ): Response {
=======
        TypeDestinationRepository $typeDestinationRepository,
        LegacySessionAuth $legacyAuth,
    ): Response
    {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
            return $response;
        }

>>>>>>> origin/HEDI_WEB1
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
<<<<<<< HEAD
            return $this->render('destination/_results.html.twig', [
=======
            return $this->render('destination/admin/_results.html.twig', [
>>>>>>> origin/HEDI_WEB1
                'destinations' => $destinations,
            ]);
        }

<<<<<<< HEAD
        return $this->render('destination/index.html.twig', [
=======
        return $this->render('destination/admin/index.html.twig', [
>>>>>>> origin/HEDI_WEB1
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
<<<<<<< HEAD
        TypeDestinationRepository $typeDestinationRepository
    ): Response {
        $destination = new Destination();
        $firstType = $typeDestinationRepository->findOneBy([], ['id' => 'ASC']);
        if (null === $firstType) {
            $this->addFlash('error', 'Ajoutez d abord un type de destination avant de creer une destination.');

            return $this->redirectToRoute('app_type_destination_new');
        }

        if (null === $destination->getTypeDestination()) {
            $destination->setTypeDestination($firstType);
=======
        TypeDestinationRepository $typeDestinationRepository,
        LegacySessionAuth $legacyAuth,
    ): Response {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
            return $response;
        }

        $destination = new Destination();
        if (null === $destination->getTypeDestination()) {
            $destination->setTypeDestination($typeDestinationRepository->findOneBy([], ['id' => 'ASC']));
>>>>>>> origin/HEDI_WEB1
        }
        $form = $this->createForm(DestinationType::class, $destination);
        $form->handleRequest($request);

<<<<<<< HEAD
        if ($form->isSubmitted()) {
            $this->applyImageInput($form, $destination, $slugger);
        }

        if ($form->isSubmitted() && $form->isValid()) {
=======
        if ($form->isSubmitted() && $form->isValid()) {
            $this->handleImageUpload($form->get('imageFile')->getData(), $destination, $slugger);
>>>>>>> origin/HEDI_WEB1
            $entityManager->persist($destination);
            $entityManager->flush();
            $this->addFlash('success', 'Destination ajoutee avec succes.');

            return $this->redirectToRoute('app_destination_index');
        }

<<<<<<< HEAD
        return $this->render('destination/new.html.twig', [
=======
        return $this->render('destination/admin/new.html.twig', [
>>>>>>> origin/HEDI_WEB1
            'form' => $form,
            'destination' => $destination,
        ]);
    }

    #[Route('/{id}', name: 'app_destination_show', methods: ['GET'])]
<<<<<<< HEAD
    public function show(Destination $destination): Response
    {
        return $this->render('destination/show.html.twig', [
=======
    public function show(Request $request, Destination $destination, LegacySessionAuth $legacyAuth): Response
    {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
            return $response;
        }

        return $this->render('destination/admin/show.html.twig', [
>>>>>>> origin/HEDI_WEB1
            'destination' => $destination,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_destination_edit', methods: ['GET', 'POST'])]
    public function edit(
        Request $request,
        Destination $destination,
        EntityManagerInterface $entityManager,
<<<<<<< HEAD
        SluggerInterface $slugger
    ): Response {
        $form = $this->createForm(DestinationType::class, $destination);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            $this->applyImageInput($form, $destination, $slugger);
        }

        if ($form->isSubmitted() && $form->isValid()) {
=======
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
>>>>>>> origin/HEDI_WEB1
            $entityManager->flush();
            $this->addFlash('success', 'Destination modifiee avec succes.');

            return $this->redirectToRoute('app_destination_index');
        }

<<<<<<< HEAD
        return $this->render('destination/edit.html.twig', [
=======
        return $this->render('destination/admin/edit.html.twig', [
>>>>>>> origin/HEDI_WEB1
            'form' => $form,
            'destination' => $destination,
        ]);
    }

    #[Route('/{id}', name: 'app_destination_delete', methods: ['POST'])]
    public function delete(
        Request $request,
        Destination $destination,
<<<<<<< HEAD
        EntityManagerInterface $entityManager
    ): Response {
        if ($this->isCsrfTokenValid('delete_destination_' . $destination->getId(), (string) $request->request->get('_token'))) {
=======
        EntityManagerInterface $entityManager,
        LegacySessionAuth $legacyAuth,
    ): Response {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
            return $response;
        }

        if ($this->isCsrfTokenValid('delete_destination', (string) $request->request->get('_token'))) {
>>>>>>> origin/HEDI_WEB1
            $destination->setStatut('Archive');
            $entityManager->flush();
            $this->addFlash('success', 'Destination supprimee avec succes. Elle ne sera plus visible au client.');
        }

        return $this->redirectToRoute('app_destination_index');
    }

<<<<<<< HEAD
    private function applyImageInput(FormInterface $form, Destination $destination, SluggerInterface $slugger): void
    {
        /** @var UploadedFile|null $uploadedFile */
        $uploadedFile = $form->get('imageFile')->getData();

        if ($uploadedFile instanceof UploadedFile) {
            try {
                $this->handleImageUpload($uploadedFile, $destination, $slugger);
            } catch (\Throwable $exception) {
                $form->get('imageFile')->addError(new FormError('Upload image impossible. Verifiez le fichier et reessayez.'));
            }

            return;
        }

        $rawImage = trim((string) $destination->getImage());
        if ('' === $rawImage) {
            $destination->setImage(null);

            return;
        }

        $normalizedImage = $this->normalizeImagePath($rawImage);
        if (null === $normalizedImage) {
            $form->get('image')->addError(new FormError('URL/chemin image invalide. Utilisez une URL http(s) ou un chemin commençant par /uploads/.'));

            return;
        }

        $destination->setImage($normalizedImage);
    }

=======
>>>>>>> origin/HEDI_WEB1
    private function handleImageUpload(?UploadedFile $uploadedFile, Destination $destination, SluggerInterface $slugger): void
    {
        if (!$uploadedFile instanceof UploadedFile) {
            return;
        }

        $originalFilename = pathinfo($uploadedFile->getClientOriginalName(), PATHINFO_FILENAME);
        $safeFilename = (string) $slugger->slug($originalFilename);
        $extension = $uploadedFile->guessExtension() ?: 'bin';
<<<<<<< HEAD
        $newFilename = $safeFilename . '-' . uniqid('', true) . '.' . $extension;
        $targetDirectory = $this->getParameter('kernel.project_dir') . '/public/uploads/destinations';
=======
        $newFilename = $safeFilename.'-'.uniqid('', true).'.'.$extension;
        $targetDirectory = $this->getParameter('kernel.project_dir').'/public/uploads/destinations';
>>>>>>> origin/HEDI_WEB1

        if (!is_dir($targetDirectory)) {
            mkdir($targetDirectory, 0777, true);
        }

        $uploadedFile->move($targetDirectory, $newFilename);
<<<<<<< HEAD
        $destination->setImage('/uploads/destinations/' . $newFilename);
    }

    private function normalizeImagePath(string $rawPath): ?string
    {
        $path = trim(str_replace('\\', '/', $rawPath));
        if ('' === $path) {
            return null;
        }

        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }

        if (str_starts_with($path, '/uploads/')) {
            return $path;
        }

        if (str_starts_with($path, 'uploads/')) {
            return '/' . $path;
        }

        // If only a filename with extension is provided, assume destination uploads folder.
        if (!str_contains($path, '/') && preg_match('/\.(png|jpe?g|webp|gif|bmp|svg)$/i', $path)) {
            return '/uploads/destinations/' . $path;
        }

        return null;
=======
        $destination->setImage('/uploads/destinations/'.$newFilename);
>>>>>>> origin/HEDI_WEB1
    }
}
