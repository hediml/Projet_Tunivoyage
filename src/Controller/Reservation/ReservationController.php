<?php

namespace App\Controller\Reservation;

use App\Controller\Shared\SessionControllerTrait;
use App\Entity\Destination\Destination;
use App\Entity\Reservation\Reservation;
use App\Form\Reservation\ReservationType;
use App\Repository\DestinationRepository;
use App\Repository\ReservationRepository;
use App\Security\SessionAuth;
use App\Service\Reservation\ReservationExcelService;
use App\Service\Reservation\ReservationUrgencyService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email as MailMessage;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/reservation')]
final class ReservationController extends AbstractController
{
    use SessionControllerTrait;

    /**
     * Returns a human-readable label for a reservation status slug.
     */
    public static function formatStatut(string $statut): string
    {
        return match (strtolower(trim($statut))) {
            'validee'   => 'Validée',
            'annulee'   => 'Annulée',
            'en_attente' => 'En attente',
            default     => ucfirst($statut),
        };
    }

    #[Route('', name: 'app_reservation_index', methods: ['GET'])]
    public function index(
        Request $request,
        ReservationRepository $reservationRepository,
        SessionAuth $legacyAuth,
        ReservationUrgencyService $urgencyService,
    ): Response {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
            return $response;
        }

        $search = trim((string) $request->query->get('search', ''));
        $statut = trim((string) $request->query->get('statut', ''));

        $reservations = $reservationRepository->findFiltered($search ?: null, $statut ?: null);

        $chartData = [];
        $membersByDestination = [];
        $reservationsByDestination = [];
        $validatedPeopleByDestination = [];

        foreach ($reservations as $res) {
            $date = $res->getDateReservation() ? $res->getDateReservation()->format('Y-m-d') : 'Non definie';
            if (!isset($chartData[$date])) {
                $chartData[$date] = 0;
            }
            $chartData[$date]++;

            $destinationName = $res->getDestination()?->getNom() ?: 'Sans destination';
            $participants = (int) ($res->getParticipants() ?? 0);
            $participants = max(0, min(10, $participants));

            $membersByDestination[$destinationName] = min(
                100,
                ($membersByDestination[$destinationName] ?? 0) + $participants
            );
            $reservationsByDestination[$destinationName] = ($reservationsByDestination[$destinationName] ?? 0) + 1;

            if ($res->getStatut() === 'validee') {
                $validatedPeopleByDestination[$destinationName] = ($validatedPeopleByDestination[$destinationName] ?? 0) + $participants;
            }
        }

        ksort($chartData);
        arsort($membersByDestination);
        arsort($reservationsByDestination);
        arsort($validatedPeopleByDestination);

        $topDestinationName = key($reservationsByDestination);
        $topDestinationCount = $topDestinationName !== null ? (int) ($reservationsByDestination[$topDestinationName] ?? 0) : 0;

        return $this->render('reservation/admin/index.html.twig', [
            'reservations'   => $reservations,
            'filters'        => ['search' => $search, 'statut' => $statut],
            'statuts'        => Reservation::STATUTS,
            'statistics'     => array_column($reservationRepository->countByStatus(), 'total', 'statut'),
            'chartData'      => $chartData,
            'membersByDestination' => $membersByDestination,
            'validatedPeopleByDestination' => $validatedPeopleByDestination,
            'topDestination' => [
                'name' => $topDestinationName,
                'count' => $topDestinationCount,
            ],
            'urgencyService' => $urgencyService,
        ]);
    }

    #[Route('/export', name: 'app_reservation_export', methods: ['GET'])]
    public function export(
        Request $request,
        ReservationRepository $reservationRepository,
        SessionAuth $legacyAuth,
        ReservationExcelService $excelService,
    ): Response {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
            return $response;
        }

        $search = trim((string) $request->query->get('search', ''));
        $statut = trim((string) $request->query->get('statut', ''));

        $reservations = $reservationRepository->findFiltered($search ?: null, $statut ?: null);

        $exportData = $excelService->exportFilteredReservations($reservations, $search, $statut);

        return new StreamedResponse(
            function () use ($exportData) {
                echo $exportData['content'];
            },
            200,
            [
                'Content-Type' => $exportData['mime_type'] . '; charset=utf-8',
                'Content-Disposition' => 'attachment;filename="' . $exportData['filename'] . '"',
            ]
        );
    }

    #[Route('/new', name: 'app_reservation_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        DestinationRepository $destinationRepository,
        SessionAuth $legacyAuth,
        ReservationExcelService $excelService,
    ): Response {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
            return $response;
        }

        $reservation = new Reservation();
        $selectedDestination = null;
        $destinationId = $request->query->getInt('destination');

        if ($destinationId > 0) {
            $selectedDestination = $destinationRepository->find($destinationId);
            if ($selectedDestination instanceof Destination) {
                $reservation->setDestination($selectedDestination);
            }
        }

        $destinations = $destinationRepository->findBy([], ['nom' => 'ASC']);
        $form = $this->createForm(ReservationType::class, $reservation, [
            'destination_choices' => $destinations,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($reservation);
            $entityManager->flush();

            if ($reservation->getStatut() === 'validee') {
                $this->saveToExcelSafely($excelService, $reservation);
            }

            $this->addFlash('success', 'Reservation enregistree avec succes.');

            return $this->redirectToRoute('app_reservation_index');
        }

        return $this->render('reservation/admin/new.html.twig', [
            'form'                 => $form,
            'reservation'          => $reservation,
            'selected_destination' => $selectedDestination,
            'destinations'         => $destinations,
            'cancel_path'          => 'app_reservation_index',
        ]);
    }

    
    #[Route('/download-confirmed', name: 'app_reservation_download_confirmed', methods: ['GET'])]
    public function downloadConfirmed(
        Request $request,
        SessionAuth $legacyAuth,
        ReservationExcelService $excelService,
        ReservationRepository $reservationRepository,
        DestinationRepository $destinationRepository,
    ): Response {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
            return $response;
        }

        $destinationId = $request->query->getInt('destination_id');
        $date          = $request->query->get('date');

        if (!$destinationId || !$date) {
            $this->addFlash('error', 'Paramètres manquants (destination_id, date).');
            return $this->redirectToRoute('app_reservation_index');
        }

        $destination = $destinationRepository->find($destinationId);
        if ($destination === null) {
            $this->addFlash('error', 'Destination introuvable.');
            return $this->redirectToRoute('app_reservation_index');
        }

        $fake = new Reservation();
        $fake->setDestination($destination);
        $fake->setDateReservation(new \DateTimeImmutable($date));

        $filePath = $excelService->resolveFilePath($fake);

        if (!file_exists($filePath)) {
            $this->addFlash('error', 'Aucun fichier Excel trouvé pour cette destination et cette date.');
            return $this->redirectToRoute('app_reservation_index');
        }

        $filename = basename($filePath);

        return new \Symfony\Component\HttpFoundation\BinaryFileResponse(
            $filePath,
            200,
            [
                'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            ]
        );
    }

    #[Route('/{id}', name: 'app_reservation_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(Request $request, Reservation $reservation, SessionAuth $legacyAuth): Response
    {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
            return $response;
        }

        return $this->render('reservation/admin/show.html.twig', [
            'reservation' => $reservation,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_reservation_edit', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function edit(
        Request $request,
        Reservation $reservation,
        EntityManagerInterface $entityManager,
        DestinationRepository $destinationRepository,
        SessionAuth $legacyAuth,
        MailerInterface $mailer,
        ReservationExcelService $excelService,
    ): Response {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
            return $response;
        }

        $originalStatus = $reservation->getStatut();

        $form = $this->createForm(ReservationType::class, $reservation, [
            'destination_choices' => $destinationRepository->findBy([], ['nom' => 'ASC']),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $newStatus = $reservation->getStatut();

            if ($newStatus === 'validee') {
                $this->saveToExcelSafely($excelService, $reservation);
            } elseif ($originalStatus === 'validee' && $newStatus !== 'validee') {
                $this->removeFromExcelSafely($excelService, $reservation);
            }

            if ($originalStatus !== $newStatus) {
                $this->sendReservationStatusEmail($reservation, $mailer);
            } else {
                $this->sendReservationUpdateEmail($reservation, $mailer);
            }

            $this->addFlash('success', 'Reservation modifiee avec succes.');

            return $this->redirectToRoute('app_reservation_index');
        }

        return $this->render('reservation/admin/edit.html.twig', [
            'form'        => $form,
            'reservation' => $reservation,
        ]);
    }

    #[Route('/{id}/status/{statut}', name: 'app_reservation_status', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function updateStatus(
        Request $request,
        Reservation $reservation,
        string $statut,
        EntityManagerInterface $entityManager,
        SessionAuth $legacyAuth,
        MailerInterface $mailer,
        ReservationExcelService $excelService,
    ): Response {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
            return $response;
        }

        if (!$this->isCsrfTokenValid('status_reservation', (string) $request->request->get('_token'))) {
            return $this->redirectToRoute('app_reservation_index');
        }

        if (!in_array($statut, Reservation::STATUTS, true)) {
            $this->addFlash('error', 'Statut de reservation invalide.');
            return $this->redirectToRoute('app_reservation_index');
        }

        $previousStatut = $reservation->getStatut();
        $reservation->setStatut($statut);
        $entityManager->flush();

        if ($statut === 'validee') {
            $this->saveToExcelSafely($excelService, $reservation);
        } elseif ($previousStatut === 'validee' && $statut !== 'validee') {
            $this->removeFromExcelSafely($excelService, $reservation);
        }

        $this->sendReservationStatusEmail($reservation, $mailer);
        $this->addFlash('success', 'Statut de reservation mis a jour.');

        return $this->redirectToRoute('app_reservation_index');
    }

    #[Route('/{id}', name: 'app_reservation_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(
        Request $request,
        Reservation $reservation,
        EntityManagerInterface $entityManager,
        SessionAuth $legacyAuth,
        MailerInterface $mailer,
        ReservationExcelService $excelService,
    ): Response {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
            return $response;
        }

        if ($this->isCsrfTokenValid('delete_reservation', (string) $request->request->get('_token'))) {
            if ($reservation->getStatut() === 'validee') {
                $this->removeFromExcelSafely($excelService, $reservation);
            }

            $entityManager->remove($reservation);
            $entityManager->flush();
            $this->sendReservationCancellationEmail($reservation, $mailer);
            $this->addFlash('success', 'Reservation supprimee avec succes.');
        }

        return $this->redirectToRoute('app_reservation_index');
    }

    private function saveToExcelSafely(ReservationExcelService $excelService, Reservation $reservation): void
    {
        if (!class_exists('\PhpOffice\PhpSpreadsheet\Spreadsheet')) {
            return;
        }

        try {
            $excelService->saveConfirmedReservation($reservation);
        } catch (\Throwable) {
            // Silently ignore
        }
    }

    private function removeFromExcelSafely(ReservationExcelService $excelService, Reservation $reservation): void
    {
        if (!class_exists('\PhpOffice\PhpSpreadsheet\Spreadsheet')) {
            return;
        }

        try {
            $excelService->removeReservationFromExcel($reservation);
        } catch (\Throwable) {
            // Silently ignore
        }
    }

    private function createCsvResponse(array $reservations): StreamedResponse
    {
        $response = new StreamedResponse(function () use ($reservations) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['ID', 'Destination', 'Date', 'Participants', 'Terrain', 'Difficulte', 'Statut', 'Client', 'Email']);
            foreach ($reservations as $reservation) {
                fputcsv($handle, [
                    $reservation->getId(),
                    $reservation->getDestination()?->getNom(),
                    $reservation->getDateReservation()?->format('Y-m-d'),
                    $reservation->getParticipants(),
                    $reservation->getTerrain(),
                    $reservation->getDifficulte(),
                    $reservation->getStatutLabel(),
                    $reservation->getNomClient(),
                    $reservation->getEmail(),
                ]);
            }
            fclose($handle);
        });

        $response->headers->set('Content-Type', 'text/csv; charset=utf-8');
        $response->headers->set('Content-Disposition', 'attachment; filename="reservations.csv"');

        return $response;
    }

    private function sendReservationStatusEmail(Reservation $reservation, MailerInterface $mailer): void
    {
        $subject = $reservation->getStatut() === 'validee' ? 'Reservation confirmee' : 'Reservation refusee';
        $message = $reservation->getStatut() === 'validee'
            ? sprintf(
                'Bonjour %s, votre reservation pour %s le %s a ete confirmee.',
                $reservation->getNomClient(),
                $reservation->getDestination()?->getNom() ?? 'votre destination',
                $reservation->getDateReservation()?->format('d/m/Y')
            )
            : sprintf(
                'Bonjour %s, votre reservation pour %s a ete refusee. Nous vous invitons a contacter le support.',
                $reservation->getNomClient(),
                $reservation->getDestination()?->getNom() ?? 'votre destination'
            );

        $this->sendEmail($reservation, $subject, $message, $mailer);
    }

    private function sendReservationUpdateEmail(Reservation $reservation, MailerInterface $mailer): void
    {
        $subject = 'Reservation mise a jour';
        $message = sprintf(
            'Bonjour %s, votre reservation pour %s a ete mise a jour. Date: %s, participants: %d.',
            $reservation->getNomClient(),
            $reservation->getDestination()?->getNom() ?? 'votre destination',
            $reservation->getDateReservation()?->format('d/m/Y'),
            $reservation->getParticipants()
        );

        $this->sendEmail($reservation, $subject, $message, $mailer);
    }

    private function sendReservationCancellationEmail(Reservation $reservation, MailerInterface $mailer): void
    {
        $subject = 'Reservation annulee';
        $message = sprintf(
            'Bonjour %s, votre reservation pour %s le %s a ete annulee.',
            $reservation->getNomClient(),
            $reservation->getDestination()?->getNom() ?? 'votre destination',
            $reservation->getDateReservation()?->format('d/m/Y')
        );

        $this->sendEmail($reservation, $subject, $message, $mailer);
    }

    private function sendEmail(Reservation $reservation, string $subject, string $message, MailerInterface $mailer): void
    {
        if (!$reservation->getEmail()) {
            return;
        }

        $email = (new MailMessage())
            ->from('noreply@tunivoyage.local')
            ->to($reservation->getEmail())
            ->subject($subject)
            ->text($message);

        try {
            $mailer->send($email);
        } catch (\Throwable) {
            // Silently ignore mail errors
        }
    }
}
