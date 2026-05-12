<?php

namespace App\Controller\Reclamation\Admin;

use App\Controller\Shared\SessionControllerTrait;
use App\Entity\Reclamation\Reclamation;
use App\Form\Reclamation\ReclamationType;
use App\Repository\Reclamation\ReclamationRepository;
use App\Security\SessionAuth;
use App\Service\AI\LocalAiService;
use App\Service\Reclamation\ReclamationProjectContextService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/reclamations')]
final class ReclamationController extends AbstractController
{
    use SessionControllerTrait;

    #[Route('', name: 'app_reclamation_admin_index', methods: ['GET'])]
    public function index(
        Request $request,
        ReclamationRepository $reclamationRepository,
        SessionAuth $legacyAuth,
    ): Response {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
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

    #[Route('/{id}', name: 'app_reclamation_admin_show', methods: ['GET'], requirements: ['id' => '\\d+'])]
    public function show(
        Request $request,
        Reclamation $reclamation,
        EntityManagerInterface $entityManager,
        SessionAuth $legacyAuth,
    ): Response
    {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
            return $response;
        }

        if ($reclamation->getStatut() === 'non_lu') {
            $reclamation->setStatut('lu');
            $entityManager->flush();
        } elseif (trim((string) $reclamation->getReponseAdmin()) !== '' && $reclamation->getStatut() !== 'repondu') {
            $reclamation->setStatut('repondu');
            $entityManager->flush();
        }

        return $this->render('reclamation/admin/show.html.twig', [
            'reclamation' => $reclamation,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_reclamation_admin_edit', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function edit(
        Request $request,
        Reclamation $reclamation,
        EntityManagerInterface $entityManager,
        LocalAiService $localAiService,
        ReclamationProjectContextService $projectContextService,
        SessionAuth $legacyAuth,
    ): Response {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
            return $response;
        }

        if (!$request->isMethod('POST')) {
            // Mark as read when admin opens the edit page
            if ($reclamation->getStatut() === 'non_lu') {
                $reclamation->setStatut('lu');
                $entityManager->flush();
            }

            // If a response already exists but statut is not yet 'repondu', fix it
            if (trim((string) $reclamation->getReponseAdmin()) !== '' && $reclamation->getStatut() !== 'repondu') {
                $reclamation->setStatut('repondu');
                $entityManager->flush();
            }

            if (trim((string) $reclamation->getReponseAdmin()) === '') {
                $reclamation->setReponseAdmin($this->buildAiReplySuggestion($reclamation, $localAiService, $projectContextService));
            }
        }

        $form = $this->createForm(ReclamationType::class, $reclamation, [
            'admin_mode' => true,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            if ($form->isValid()) {
                $hasResponse = trim((string) $reclamation->getReponseAdmin()) !== '';

                if ($request->request->has('send_reply')) {
                    if (!$hasResponse) {
                        $form->get('reponseAdmin')->addError(new FormError('Saisissez une reponse avant l\'envoi.'));
                    } else {
                        $reclamation->setStatut('repondu');
                        $entityManager->flush();
                        $this->addFlash('success', 'Reponse envoyee avec succes.');

                        return $this->redirectToRoute('app_reclamation_admin_show', ['id' => $reclamation->getId()]);
                    }
                } else {
                    if ($hasResponse) {
                        $reclamation->setStatut('repondu');
                    } elseif ($reclamation->getStatut() === 'non_lu') {
                        $reclamation->setStatut('lu');
                    }

                    $entityManager->flush();
                    $this->addFlash('success', $hasResponse ? 'Brouillon enregistre avec reponse. Statut mis a jour : Repondu.' : 'Brouillon enregistre.');

                    return $this->redirectToRoute('app_reclamation_admin_edit', ['id' => $reclamation->getId()]);
                }
            }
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
        EntityManagerInterface $entityManager,
        SessionAuth $legacyAuth,
    ): Response {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
            return $response;
        }

        if ($this->isCsrfTokenValid('delete_admin_reclamation', (string) $request->request->get('_token'))) {
            $entityManager->remove($reclamation);
            $entityManager->flush();
            $this->addFlash('success', 'Reclamation supprimee avec succes.');
        }

        return $this->redirectToRoute('app_reclamation_admin_index');
    }

    private function buildAiReplySuggestion(
        Reclamation $reclamation,
        LocalAiService $localAiService,
        ReclamationProjectContextService $projectContextService,
    ): string
    {
        $clientName = trim((string) $reclamation->getNomClient());
        $type = trim((string) $reclamation->getType());
        $message = trim((string) $reclamation->getMessage());
        $context = $this->extractComplaintContext($message, $type);
        $projectKnowledge = $projectContextService->buildKnowledgeContext($reclamation, $context['domain']);

        if ($context['intent'] === 'unclear') {
            return $this->buildSpecificFallbackReply($clientName, $type, $message, $context);
        }

        // For cancellation intent: look up the client's actual reservation for the mentioned destination
        $cancellationReservations = [];
        if ($context['intent'] === 'cancellation' && $context['destination'] !== null) {
            $email = trim((string) $reclamation->getEmailClient());
            $cancellationReservations = $projectContextService->findClientReservationsForDestination(
                $email,
                $clientName,
                $context['destination']
            );
        }

        // For cancellation with a known destination: reply immediately without AI if we have enough data
        if ($context['intent'] === 'cancellation' && $context['destination'] !== null) {
            return $this->buildSpecificFallbackReply($clientName, $type, $message, $context, $projectKnowledge, $cancellationReservations);
        }

        if ($context['domain'] === 'destination' && $this->isDestinationUnavailable($projectKnowledge)) {
            $destinationLabel = $context['destination'] !== null ? ' "' . $context['destination'] . '"' : '';

            return "Bonjour " . ($clientName !== '' ? $clientName : 'Madame, Monsieur') . ",\n\n"
                . "Merci pour votre message. La destination" . $destinationLabel . " est actuellement indisponible selon nos donnees.\n\n"
                . "Notre equipe peut vous proposer des alternatives disponibles avec des dates proches.\n"
                . "Si vous le souhaitez, indiquez votre periode de voyage souhaitee et votre budget pour une proposition precise.\n\n"
                . "Cordialement,\nService Support TuniVoyage";
        }

        $systemPrompt = 'Tu es un agent support client senior de TuniVoyage. '
            . 'Tu rediges uniquement des reponses admin de reclamation en francais. '
            . 'Ta reponse doit etre concrete et repondre exactement a la demande du client, pas une reponse generique. '
            . 'Tu dois utiliser les donnees du contexte interne si elles existent (destinations, reservations, boutique). '
            . 'Ne jamais inventer des disponibilites, des prix, des dates ou des statuts. '
            . 'Dans la premiere phrase, reformule clairement le probleme du client. '
            . 'Ensuite, indique une action precise de TuniVoyage, puis un delai realiste. '
            . 'Si le client demande une modification de reservation, confirme que la demande sera verifiee sur le dossier. '
            . 'N invente jamais une action impossible, ne parle pas de sujets non demandes, ne fais pas une simple reponse standard.';

        $userPrompt = sprintf(
            "Genere une proposition de reponse SAV tres precise pour cette reclamation.\n"
            . "Client: %s\n"
            . "Type: %s\n"
            . "Message exact du client: %s\n"
            . "Resume du besoin detecte: %s\n"
            . "Contexte projet (donnees existantes):\n%s\n"
            . "Contraintes obligatoires:\n"
            . "1. Repondre directement a la demande du client.\n"
            . "2. Citer le sujet exact de la reclamation dans la premiere phrase.\n"
            . "3. Donner une action concrete que l'equipe va faire.\n"
            . "4. Donner un delai raisonnable.\n"
            . "5. Finir par une formule polie.\n"
            . "6. Ne pas utiliser de reponse vide, vague ou generique.\n"
            . "7. Si la demande concerne destination/boutique/reservation, repondre a partir des donnees du contexte seulement.\n"
            . "8. Si la destination demandee est indisponible, le dire directement et proposer des alternatives.\n"
            . "9. N afficher le stock que si la demande est explicitement liee a un produit boutique.\n"
            . "Format: 2 courts paragraphes maximum + 2 puces maximum.",
            $clientName !== '' ? $clientName : 'Client',
            $type !== '' ? $type : 'Reclamation',
            $message,
            $context['summary'],
            $projectKnowledge
        );

        try {
            if ($localAiService->isHealthy()) {
                $result = $localAiService->chat($userPrompt, $systemPrompt, 0.1);
                $reply = trim((string) ($result['response'] ?? ''));
                if ($this->isRelevantAiReply($reply, $context)) {
                    return $reply;
                }
            }
        } catch (\Throwable) {
        }

        return $this->buildSpecificFallbackReply($clientName, $type, $message, $context, $projectKnowledge, $cancellationReservations);
    }

    /**
     * @return array{intent:string, domain:string, summary:string, requestedCount:?string, destination:?string, keywords:string[]}
     */
    private function extractComplaintContext(string $message, string $type): array
    {
        $normalized = $this->normalizeText($message . ' ' . $type);
        $intent = 'general';
        $domain = $this->detectComplaintDomain($normalized);

        if ($this->isUnclearComplaintMessage($message)) {
            $intent = 'unclear';
        }

        if ($intent !== 'unclear' && str_contains($normalized, 'reservation') && (
            str_contains($normalized, 'changer')
            || str_contains($normalized, 'modifier')
            || str_contains($normalized, 'nombre')
            || str_contains($normalized, 'personne')
        )) {
            $intent = 'reservation_change';
        } elseif (str_contains($normalized, 'annulation') || str_contains($normalized, 'annuler')) {
            $intent = 'cancellation';
        } elseif (str_contains($normalized, 'remboursement') || str_contains($normalized, 'rembour')) {
            $intent = 'refund';
        } elseif (str_contains($normalized, 'paiement') || str_contains($normalized, 'payer') || str_contains($normalized, 'carte')) {
            $intent = 'payment';
        } elseif (str_contains($normalized, 'retard') || str_contains($normalized, 'delai') || str_contains($normalized, 'attente')) {
            $intent = 'delay';
        }

        $requestedCount = null;
        if (preg_match('/\b(\d{1,2})\b/u', $message, $matches) === 1) {
            $requestedCount = $matches[1];
        }

        $destination = null;
        if (preg_match('/reservation\s+(?:de|pour|a)\s+([^\.,!\n]+)/iu', $message, $matches) === 1) {
            $destination = trim($matches[1]);
        } elseif (preg_match('/annul(?:er|ation)\s+(?:la\s+)?(?:reservation\s+)?(?:de|pour|a)\s+([^\.,!\n]+)/iu', $message, $matches) === 1) {
            $destination = trim($matches[1]);
        } elseif (preg_match('/voyage\s+(?:de|vers|a)\s+([^\.,!\n]+)/iu', $message, $matches) === 1) {
            $destination = trim($matches[1]);
        } elseif (preg_match('/(?:aller|partir|destination)\s+(?:a|au|aux|vers|de)\s+([^\.,!\n]+)/iu', $message, $matches) === 1) {
            $destination = trim($matches[1]);
        }

        $summary = match ($intent) {
            'unclear' => 'Le message du client est trop flou pour identifier une demande claire',
            'reservation_change' => 'Le client demande une modification de reservation',
            'cancellation' => 'Le client demande une annulation',
            'refund' => 'Le client demande un remboursement ou une compensation',
            'payment' => 'Le client signale un probleme de paiement',
            'delay' => 'Le client signale un retard ou un delai',
            default => 'Le client attend une reponse precise sur sa reclamation',
        };

        if ($requestedCount !== null && $intent === 'reservation_change') {
            $summary .= ' avec un nombre souhaite de ' . $requestedCount . ' personnes';
        }

        if ($destination !== null) {
            $summary .= ' pour le voyage ' . $destination;
        }

        $keywords = array_values(array_filter([
            $intent === 'unclear' ? 'preciser' : null,
            $intent === 'reservation_change' ? 'reservation' : null,
            $intent === 'reservation_change' ? 'personne' : null,
            $intent === 'reservation_change' ? 'modifier' : null,
            $intent === 'cancellation' ? 'annulation' : null,
            $intent === 'refund' ? 'remboursement' : null,
            $intent === 'payment' ? 'paiement' : null,
            $intent === 'delay' ? 'retard' : null,
            $requestedCount,
            $destination,
        ]));

        return [
            'intent' => $intent,
            'domain' => $domain,
            'summary' => $summary,
            'requestedCount' => $requestedCount,
            'destination' => $destination,
            'keywords' => $keywords,
        ];
    }

    /**
     * @param array{intent:string, domain:string, summary:string, requestedCount:?string, destination:?string, keywords:string[]} $context
     */
    private function isRelevantAiReply(string $reply, array $context): bool
    {
        $reply = trim($reply);
        if ($reply === '' || mb_strlen($reply) < 80) {
            return false;
        }

        $normalizedReply = $this->normalizeText($reply);

        foreach (['nous avons bien recu votre reclamation', 'solution adaptee', 'dans les meilleurs delais'] as $genericPhrase) {
            if (str_contains($normalizedReply, $genericPhrase) && count($context['keywords']) > 0) {
                $matchedKeywords = 0;
                foreach ($context['keywords'] as $keyword) {
                    if ($keyword !== null && $keyword !== '' && str_contains($normalizedReply, $this->normalizeText((string) $keyword))) {
                        ++$matchedKeywords;
                    }
                }

                if ($matchedKeywords === 0) {
                    return false;
                }
            }
        }

        if ($context['intent'] === 'reservation_change') {
            return str_contains($normalizedReply, 'reservation')
                && (str_contains($normalizedReply, 'modifier') || str_contains($normalizedReply, 'changement'))
                && (str_contains($normalizedReply, 'personne') || str_contains($normalizedReply, 'voyageur'));
        }

        return true;
    }

    /**
     * @param array{intent:string, domain:string, summary:string, requestedCount:?string, destination:?string, keywords:string[]} $context
     * @param array<int, array{id: int, destination: string, date: string, statut: string, participants: int}> $cancellationReservations
     */
    private function buildSpecificFallbackReply(string $clientName, string $type, string $message, array $context, string $projectKnowledge = '', array $cancellationReservations = []): string
    {
        $greeting = 'Bonjour ' . ($clientName !== '' ? $clientName : 'Madame, Monsieur') . ",\n\n";
        $destinationText = $context['destination'] !== null ? ' pour votre voyage ' . $context['destination'] : '';
        $countText = $context['requestedCount'] !== null ? ' a ' . $context['requestedCount'] . ' personnes' : '';
        $dataHint = trim($projectKnowledge) !== ''
            ? "\n\nReference donnees projet:\n" . $this->extractCompactDataHint($projectKnowledge, $context['domain'])
            : '';

        return match ($context['intent']) {
            'unclear' => $greeting
                . "Merci pour votre message. Votre reclamation n'est pas encore assez claire pour que nous puissions la traiter correctement.\n\n"
                . "SVP, veuillez bien preciser votre reclamation :\n"
                . "- le probleme exact rencontre\n"
                . "- le numero de reservation (si disponible)\n"
                . "- la date, la destination ou tout detail utile\n\n"
                . "Des reception de ces informations, nous traiterons votre demande en priorite.\n\n"
                . "Cordialement,\nService Support TuniVoyage",
            'reservation_change' => $greeting
                . 'Nous avons bien pris en compte votre demande de modification du nombre de participants'
                . $destinationText
                . $countText
                . ". Notre equipe reservation va verifier la disponibilite ainsi que l'impact eventuel sur le tarif de votre dossier.\n\n"
                . "Prochaines etapes :\n"
                . "- Verification de votre reservation actuelle et des places disponibles\n"
                . "- Retour de notre equipe avec confirmation ou proposition alternative sous 24 a 48 heures\n\n"
                . "Si vous avez le numero de reservation, vous pouvez aussi le communiquer pour accelerer le traitement.\n\n"
                . "Cordialement,\nService Support TuniVoyage",
            'cancellation' => $this->buildCancellationReply($greeting, $context, $cancellationReservations),
            'refund' => $greeting
                . "Nous avons bien pris en compte votre demande concernant un remboursement ou une compensation. Votre dossier va etre examine afin de verifier les elements necessaires et de vous proposer une suite adaptee.\n\n"
                . "Prochaines etapes :\n"
                . "- Verification administrative de votre dossier\n"
                . "- Retour de notre equipe sous 24 a 48 heures\n\n"
                . "Cordialement,\nService Support TuniVoyage",
            'payment' => $greeting
                . "Nous avons bien recu votre signalement concernant le paiement. Notre equipe va verifier l'etat de la transaction et les informations associees a votre dossier afin de vous apporter une reponse precise.\n\n"
                . "Prochaines etapes :\n"
                . "- Controle du statut de paiement\n"
                . "- Retour avec la marche a suivre sous 24 heures\n\n"
                . "Cordialement,\nService Support TuniVoyage",
            'delay' => $greeting
                . "Nous avons bien note votre reclamation concernant un retard ou un delai de traitement. Votre dossier va etre verifie en priorite afin de vous communiquer une mise a jour claire dans les meilleurs temps.\n\n"
                . "Prochaines etapes :\n"
                . "- Verification de l'avancement de votre dossier\n"
                . "- Retour de notre equipe sous 24 heures\n\n"
                . "Cordialement,\nService Support TuniVoyage",
            default => $greeting
                . 'Nous avons bien pris connaissance de votre message concernant '
                . ($type !== '' ? strtolower($type) : 'votre reclamation')
                . ". Notre equipe va etudier votre demande avec attention afin de vous apporter une reponse precise et adaptee a votre situation.\n\n"
                . "Prochaines etapes :\n"
                . "- Analyse de votre dossier\n"
                . "- Retour de notre equipe sous 24 a 48 heures\n\n"
                . "Rappel de votre demande: " . $message . "\n\n"
                . $dataHint . "\n\n"
                . "Cordialement,\nService Support TuniVoyage",
        };
    }

    /**
     * Build a precise cancellation reply based on whether the client has an actual reservation for the destination.
     *
     * @param array{intent:string, domain:string, summary:string, requestedCount:?string, destination:?string, keywords:string[]} $context
     * @param array<int, array{id: int, destination: string, date: string, statut: string, participants: int}> $cancellationReservations
     */
    private function buildCancellationReply(string $greeting, array $context, array $cancellationReservations): string
    {
        $destinationLabel = $context['destination'] !== null ? ucfirst(mb_strtolower(trim($context['destination']))) : null;

        if (count($cancellationReservations) > 0) {
            // At least one reservation found — list them and confirm the cancellation request
            $res = $cancellationReservations[0]; // Use the most recent one (ordered DESC)
            $reservationId  = $res['id'];
            $reservationDest = $res['destination'];
            $reservationDate = $res['date'];
            $reservationStatut = $res['statut'];
            $reservationParticipants = $res['participants'];

            $participantsText = $reservationParticipants > 0
                ? ' pour ' . $reservationParticipants . ' participant' . ($reservationParticipants > 1 ? 's' : '')
                : '';

            $reply  = $greeting;
            $reply .= "Nous avons bien identifie votre demande d'annulation"
                . ($destinationLabel !== null ? ' pour la destination ' . $destinationLabel : '')
                . ".\n\n";
            $reply .= "Apres verification de votre compte, nous avons trouve la reservation suivante :\n";
            $reply .= "- Reservation #" . $reservationId . " | " . $reservationDest
                . " | Date : " . $reservationDate
                . $participantsText
                . " | Statut actuel : " . $reservationStatut . "\n\n";

            if (count($cancellationReservations) > 1) {
                $reply .= "D'autres reservations sous votre compte existent egalement pour cette destination.\n\n";
            }

            $reply .= "Pour finaliser l'annulation, voici les prochaines etapes :\n";
            $reply .= "- Verification des conditions d'annulation applicables a votre dossier (frais eventuels selon la periode)\n";
            $reply .= "- Confirmation ecrite de la decision d'annulation envoyee a votre adresse email\n";
            $reply .= "- Si remboursement applicable : traitement sous 5 a 10 jours ouvres\n\n";
            $reply .= "Si vous souhaitez confirmer l'annulation, merci de repondre a cet email ou de nous contacter directement avec la reference #" . $reservationId . ".\n\n";
            $reply .= "Cordialement,\nService Support TuniVoyage";

            return $reply;
        }

        // No reservation found for that destination
        $reply  = $greeting;
        $reply .= "Nous avons bien recu votre demande d'annulation"
            . ($destinationLabel !== null ? ' pour la destination ' . $destinationLabel : '')
            . ".\n\n";

        if ($destinationLabel !== null) {
            $reply .= "Apres verification, nous n'avons trouve aucune reservation active pour la destination \""
                . $destinationLabel
                . "\" associee a votre compte.\n\n";
            $reply .= "Il est possible que la reservation soit enregistree sous un autre email ou sous un autre nom. Merci de nous communiquer :\n";
            $reply .= "- Votre numero de reservation (si disponible)\n";
            $reply .= "- L'email utilise lors de la reservation\n";
            $reply .= "- La date approximative de creation de la reservation\n\n";
        } else {
            $reply .= "Afin de traiter votre demande, merci de nous fournir votre numero de reservation ainsi que la destination concernee.\n\n";
        }

        $reply .= "Des reception de ces informations, notre equipe traitera votre demande en priorite.\n\n";
        $reply .= "Cordialement,\nService Support TuniVoyage";

        return $reply;
    }

    private function extractCompactDataHint(string $projectKnowledge, string $domain): string
    {
        $lines = array_values(array_filter(array_map('trim', explode("\n", $projectKnowledge))));
        $picked = [];
        $currentSection = '';

        foreach ($lines as $line) {
            if (str_ends_with($line, ':')) {
                $currentSection = $line;
                continue;
            }

            if ($domain === 'destination' && $currentSection !== 'DESTINATIONS_PERTINENTES:') {
                continue;
            }

            if ($domain === 'reservation' && $currentSection !== 'RESERVATIONS_CLIENT:') {
                continue;
            }

            if ($domain === 'boutique' && $currentSection !== 'PRODUITS_BOUTIQUE_PERTINENTS:') {
                continue;
            }

            if (str_starts_with($line, '- ')) {
                if ($domain !== 'boutique') {
                    $line = preg_replace('/\s*\|\s*stock:\s*\d+/iu', '', $line) ?? $line;
                }
                $picked[] = $line;
            }

            if (count($picked) >= 3) {
                break;
            }
        }

        return count($picked) > 0 ? implode("\n", $picked) : '- Aucune donnee detaillee disponible pour cette demande.';
    }

    private function isDestinationUnavailable(string $projectKnowledge): bool
    {
        $lines = array_map('trim', explode("\n", $projectKnowledge));
        $inDestinationSection = false;
        $hasDestination = false;
        $hasAvailableDestination = false;

        foreach ($lines as $line) {
            if ($line === 'DESTINATIONS_PERTINENTES:') {
                $inDestinationSection = true;
                continue;
            }

            if ($inDestinationSection && str_ends_with($line, ':')) {
                break;
            }

            if (!$inDestinationSection || !str_starts_with($line, '- ')) {
                continue;
            }

            if (str_contains($this->normalizeText($line), 'aucune destination trouvee')) {
                continue;
            }

            $hasDestination = true;
            $normalizedLine = $this->normalizeText($line);
            if (str_contains($normalizedLine, 'statut: ouvert') || str_contains($normalizedLine, 'statut: en attente')) {
                $hasAvailableDestination = true;
            }
        }

        return !$hasDestination || !$hasAvailableDestination;
    }

    private function detectComplaintDomain(string $normalizedText): string
    {
        if (
            str_contains($normalizedText, 'boutique')
            || str_contains($normalizedText, 'produit')
            || str_contains($normalizedText, 'materiel')
            || str_contains($normalizedText, 'commande')
            || str_contains($normalizedText, 'article')
        ) {
            return 'boutique';
        }

        if (
            str_contains($normalizedText, 'reservation')
            || str_contains($normalizedText, 'reserver')
            || str_contains($normalizedText, 'annulation')
            || str_contains($normalizedText, 'participants')
        ) {
            return 'reservation';
        }

        if (
            str_contains($normalizedText, 'destination')
            || str_contains($normalizedText, 'voyage')
            || str_contains($normalizedText, 'aller a')
            || str_contains($normalizedText, 'date de voyage')
            || str_contains($normalizedText, 'disponible')
        ) {
            return 'destination';
        }

        return 'general';
    }

    private function normalizeText(string $text): string
    {
        $text = mb_strtolower(trim($text));
        $replacements = [
            'e' => ['é', 'è', 'ê', 'ë'],
            'a' => ['à', 'â', 'ä'],
            'i' => ['î', 'ï'],
            'o' => ['ô', 'ö'],
            'u' => ['ù', 'û', 'ü'],
            'c' => ['ç'],
        ];

        foreach ($replacements as $plain => $chars) {
            $text = str_replace($chars, $plain, $text);
        }

        return $text;
    }

    private function isUnclearComplaintMessage(string $message): bool
    {
        $normalized = $this->normalizeText($message);

        if ($normalized === '' || mb_strlen($normalized) < 8) {
            return true;
        }

        preg_match_all('/[a-z0-9]+/u', $normalized, $matches);
        $tokens = $matches[0] ?? [];

        if (count($tokens) === 0) {
            return true;
        }

        $knownWords = [
            'reservation', 'reservation', 'voyage', 'client', 'probleme', 'pb', 'paiement', 'annulation', 'remboursement',
            'retard', 'destination', 'personne', 'personnes', 'changer', 'modifier', 'date', 'hotel', 'vol',
        ];

        $knownWordCount = 0;
        $meaningfulTokenCount = 0;
        $repeatedTokenCount = 0;

        foreach ($tokens as $token) {
            if (mb_strlen($token) >= 3) {
                ++$meaningfulTokenCount;
            }

            if (in_array($token, $knownWords, true)) {
                ++$knownWordCount;
            }

            if (preg_match('/^(.)\1{3,}$/u', $token) === 1) {
                ++$repeatedTokenCount;
            }
        }

        if ($repeatedTokenCount >= 1 && $knownWordCount === 0) {
            return true;
        }

        if ($knownWordCount === 0 && $meaningfulTokenCount <= 2) {
            return true;
        }

        $lettersOnly = preg_replace('/[^a-z]/u', '', $normalized);
        $vowels = preg_match_all('/[aeiouy]/u', $lettersOnly, $vowelMatches);
        $letterCount = mb_strlen((string) $lettersOnly);

        if ($letterCount > 0) {
            $vowelRatio = $vowels / $letterCount;
            if ($knownWordCount === 0 && $vowelRatio < 0.15) {
                return true;
            }
        }

        return false;
    }
}
