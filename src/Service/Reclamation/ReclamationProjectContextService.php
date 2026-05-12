<?php

declare(strict_types=1);

namespace App\Service\Reclamation;

use App\Entity\Boutique\Materiel;
use App\Entity\Destination\Destination;
use App\Entity\Reservation\Reservation;
use App\Entity\Reclamation\Reclamation;
use App\Repository\Boutique\MaterielRepository;
use App\Repository\DestinationRepository;
use App\Repository\ReservationRepository;

class ReclamationProjectContextService
{
    public function __construct(
        private readonly DestinationRepository $destinationRepository,
        private readonly ReservationRepository $reservationRepository,
        private readonly MaterielRepository $materielRepository,
    ) {
    }

    public function buildKnowledgeContext(Reclamation $reclamation, string $domain = 'general'): string
    {
        $message = trim((string) $reclamation->getMessage());
        $email = trim((string) $reclamation->getEmailClient());
        $clientName = trim((string) $reclamation->getNomClient());
        $isBoutiqueQuery = $domain === 'boutique';
        $isDestinationQuery = $domain === 'destination';

        $keywords = $this->extractKeywords($message);
        $destinations = $this->findRelevantDestinations($keywords, $isDestinationQuery);
        $products = $this->findRelevantProducts($keywords, $isBoutiqueQuery);

        $reservations = [];
        if ($email !== '') {
            $reservations = $this->reservationRepository->findFiltered($email, null);
        } elseif ($clientName !== '') {
            $reservations = $this->reservationRepository->findFiltered($clientName, null);
        }
        $reservations = array_slice($reservations, 0, 5);

        $lines = [];
        $lines[] = 'CONTEXTE_INTERNE_TUNIVOYAGE:';
        $lines[] = 'DESTINATIONS_PERTINENTES:';

        if (count($destinations) === 0) {
            $lines[] = '- Aucune destination trouvee.';
        } else {
            foreach ($destinations as $destination) {
                $dateLabel = $destination->getDateVoyage()?->format('d/m/Y') ?? 'N/A';
                $lines[] = sprintf(
                    '- %s | ville: %s | date: %s | statut: %s',
                    (string) ($destination->getNom() ?? 'Destination'),
                    (string) ($destination->getVille() ?? 'N/A'),
                    $dateLabel,
                    (string) ($destination->getStatut() ?? 'N/A')
                );
            }
        }

        $lines[] = 'PRODUITS_BOUTIQUE_PERTINENTS:';
        if (!$isBoutiqueQuery) {
            $lines[] = '- Non applicable a cette reclamation.';
        } elseif (count($products) === 0) {
            $lines[] = '- Aucun produit disponible trouve.';
        } else {
            foreach ($products as $product) {
                $lines[] = sprintf(
                    '- %s | prix: %.2f DT | stock: %d',
                    (string) ($product->getNom() ?? 'Produit'),
                    (float) ($product->getPrix() ?? 0),
                    (int) ($product->getQuantite() ?? 0)
                );
            }
        }

        $lines[] = 'RESERVATIONS_CLIENT:';
        if (count($reservations) === 0) {
            $lines[] = '- Aucune reservation associee trouvee pour ce client.';
        } else {
            foreach ($reservations as $reservation) {
                $dateLabel = $reservation->getDateReservation()?->format('d/m/Y') ?? 'N/A';
                $destinationName = $reservation->getDestination()?->getNom() ?? 'Destination non precisee';
                $lines[] = sprintf(
                    '- #%d | destination: %s | date reservation: %s | statut: %s | participants: %d',
                    (int) ($reservation->getId() ?? 0),
                    $destinationName,
                    $dateLabel,
                    (string) ($reservation->getStatut() ?? 'N/A'),
                    (int) ($reservation->getParticipants() ?? 0)
                );
            }
        }

        return implode("\n", $lines);
    }

    /**
     * Look up reservations for a given client (email or name) filtered by destination keyword.
     * Performs a fuzzy search: tries the full keyword, then each space-separated token.
     * Returns an array of structured data ready for reply generation.
     *
     * @return array<int, array{id: int, destination: string, date: string, statut: string, participants: int}>
     */
    public function findClientReservationsForDestination(
        string $email,
        string $clientName,
        string $destinationKeyword
    ): array {
        $destinationKeyword = trim($destinationKeyword);
        if ($destinationKeyword === '') {
            return [];
        }

        // Normalize for DB search (accent-free, lowercase)
        $normalized = $this->normalizeText($destinationKeyword);

        // Try full keyword first, then individual tokens
        $searchTerms = [$normalized];
        $tokens = preg_split('/\s+/u', $normalized, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        foreach ($tokens as $token) {
            if (mb_strlen($token) >= 3) {
                $searchTerms[] = $token;
            }
        }
        $searchTerms = array_values(array_unique($searchTerms));

        $found = [];
        foreach ($searchTerms as $term) {
            $reservations = $this->reservationRepository->findByClientForDestination($email, $clientName, $term);
            foreach ($reservations as $reservation) {
                $id = (int) ($reservation->getId() ?? 0);
                if ($id > 0 && !isset($found[$id])) {
                    $found[$id] = [
                        'id'           => $id,
                        'destination'  => (string) ($reservation->getDestination()?->getNom() ?? 'Destination inconnue'),
                        'date'         => $reservation->getDateReservation()?->format('d/m/Y') ?? 'N/A',
                        'statut'       => (string) ($reservation->getStatut() ?? 'N/A'),
                        'participants' => (int) ($reservation->getParticipants() ?? 0),
                    ];
                }
            }
            if (count($found) > 0) {
                break; // Stop at first term that returns results
            }
        }

        return array_values($found);
    }

    /**
     * @param string[] $keywords
     *
     * @return Destination[]
     */
    private function findRelevantDestinations(array $keywords, bool $strictSearch = false): array
    {
        $candidates = [];

        if (count($keywords) > 0) {
            $searchTerm = implode(' ', array_slice($keywords, 0, 4));
            foreach ($this->destinationRepository->findByFilters($searchTerm, null, null, null, null, null, null, null, null) as $destination) {
                $id = (int) ($destination->getId() ?? 0);
                if ($id > 0) {
                    $candidates[$id] = $destination;
                }
            }

            foreach (array_slice($keywords, 0, 6) as $keyword) {
                foreach ($this->destinationRepository->findByFilters($keyword, null, null, null, null, null, null, null, null) as $destination) {
                    $id = (int) ($destination->getId() ?? 0);
                    if ($id > 0) {
                        $candidates[$id] = $destination;
                    }
                }
            }
        }

        if (count($candidates) === 0 && !$strictSearch) {
            return array_slice($this->destinationRepository->findUpcomingTrips(5), 0, 5);
        }

        if (count($candidates) === 0 && $strictSearch) {
            return [];
        }

        $ranked = [];
        foreach ($candidates as $destination) {
            $ranked[] = [
                'item' => $destination,
                'score' => $this->scoreDestination($destination, $keywords),
            ];
        }

        usort($ranked, static function (array $a, array $b): int {
            return $b['score'] <=> $a['score'];
        });

        return array_values(array_map(static fn (array $entry): Destination => $entry['item'], array_slice($ranked, 0, 5)));
    }

    /**
     * @param string[] $keywords
     *
     * @return Materiel[]
     */
    private function findRelevantProducts(array $keywords, bool $strictSearch = false): array
    {
        if (!$strictSearch) {
            return [];
        }

        $candidates = [];

        if (count($keywords) > 0) {
            $searchTerm = implode(' ', array_slice($keywords, 0, 4));
            foreach ($this->materielRepository->findByFilters($searchTerm, null, true) as $product) {
                $id = (int) ($product->getId() ?? 0);
                if ($id > 0) {
                    $candidates[$id] = $product;
                }
            }

            foreach (array_slice($keywords, 0, 6) as $keyword) {
                foreach ($this->materielRepository->findByFilters($keyword, null, true) as $product) {
                    $id = (int) ($product->getId() ?? 0);
                    if ($id > 0) {
                        $candidates[$id] = $product;
                    }
                }
            }
        }

        if (count($candidates) === 0) {
            return array_slice($this->materielRepository->findByFilters(null, null, true), 0, 5);
        }

        $ranked = [];
        foreach ($candidates as $product) {
            $ranked[] = [
                'item' => $product,
                'score' => $this->scoreProduct($product, $keywords),
            ];
        }

        usort($ranked, static function (array $a, array $b): int {
            return $b['score'] <=> $a['score'];
        });

        return array_values(array_map(static fn (array $entry): Materiel => $entry['item'], array_slice($ranked, 0, 5)));
    }

    /**
     * @param string[] $keywords
     */
    private function scoreDestination(Destination $destination, array $keywords): int
    {
        $haystack = $this->normalizeText(implode(' ', [
            (string) ($destination->getNom() ?? ''),
            (string) ($destination->getVille() ?? ''),
            (string) ($destination->getRegion() ?? ''),
            (string) ($destination->getDescription() ?? ''),
        ]));

        return $this->scoreAgainstKeywords($haystack, $keywords);
    }

    /**
     * @param string[] $keywords
     */
    private function scoreProduct(Materiel $product, array $keywords): int
    {
        $haystack = $this->normalizeText(implode(' ', [
            (string) ($product->getNom() ?? ''),
            (string) ($product->getDescription() ?? ''),
            (string) ($product->getCategorie()?->getNom() ?? ''),
        ]));

        return $this->scoreAgainstKeywords($haystack, $keywords);
    }

    /**
     * @param string[] $keywords
     */
    private function scoreAgainstKeywords(string $haystack, array $keywords): int
    {
        if ($haystack === '') {
            return 0;
        }

        $score = 0;
        $haystackTokens = preg_split('/\s+/u', $haystack, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        foreach ($keywords as $keyword) {
            $needle = $this->normalizeText($keyword);
            if ($needle === '' || mb_strlen($needle) < 3) {
                continue;
            }

            if (str_contains($haystack, $needle)) {
                $score += 40;
                continue;
            }

            foreach ($haystackTokens as $token) {
                if ($token === '') {
                    continue;
                }

                $distance = levenshtein($needle, $token);
                if ($distance <= 2) {
                    $score += 25;
                    continue 2;
                }

                similar_text($needle, $token, $percent);
                if ($percent >= 75) {
                    $score += 15;
                    continue 2;
                }
            }
        }

        return $score;
    }

    /**
     * @return string[]
     */
    private function extractKeywords(string $message): array
    {
        $normalized = $this->normalizeText($message);
        $normalized = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $normalized) ?? '';
        $parts = preg_split('/\s+/u', $normalized, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        $stopWords = [
            'je', 'tu', 'il', 'elle', 'nous', 'vous', 'ils', 'elles', 'de', 'du', 'des', 'la', 'le', 'les',
            'un', 'une', 'et', 'ou', 'a', 'au', 'aux', 'en', 'dans', 'sur', 'pour', 'avec', 'sans', 'mon', 'ma',
            'mes', 'ton', 'ta', 'tes', 'son', 'sa', 'ses', 'ce', 'cet', 'cette', 'ces', 'svp', 'cvp', 'merci',
            'bonjour', 'salut', 'reclamation',
        ];

        $keywords = [];
        foreach ($parts as $part) {
            if (mb_strlen($part) < 3) {
                continue;
            }

            if (in_array($part, $stopWords, true)) {
                continue;
            }

            $keywords[] = $part;
        }

        return array_values(array_unique($keywords));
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
}
