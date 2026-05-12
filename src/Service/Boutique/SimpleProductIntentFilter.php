<?php

declare(strict_types=1);

namespace App\Service\Boutique;

use App\Entity\Boutique\Categorie;
use App\Repository\Boutique\CategorieRepository;
use App\Repository\Boutique\MaterielRepository;

/**
 * Lightweight intent filter (no AI, no external services).
 * Converts a free-text request (e.g. "je veux faire une chasse")
 * into a set of keywords and filters products by name/category/description.
 */
final class SimpleProductIntentFilter
{
    public function __construct(
        private readonly MaterielRepository $materielRepository,
        private readonly CategorieRepository $categorieRepository,
    ) {}

    /**
     * @return int[] Matching product ids
     */
    public function filterIds(string $query, int $limit = 48): array
    {
        $query = trim($query);
        if ($query === '') {
            return [];
        }

        $keywords = $this->extractKeywords($query);
        if ($keywords === []) {
            return [];
        }

        $categorie = $this->guessCategorie($keywords);

        $results = $this->materielRepository->findByIntentKeywords($keywords, $categorie, true, $limit);

        return array_map(static fn ($m): int => (int) $m->getId(), $results);
    }

    /**
     * @return string[]
     */
    private function extractKeywords(string $query): array
    {
        $normalized = mb_strtolower($query);

        // Very small synonym map (extend as needed).
        $synonyms = [
            'chasse' => ['chasse', 'fusil', 'munitions', 'camo', 'camouflage', 'gilet', 'couteau', 'lampe', 'jumelles', 'piège', 'piege'],
            'camping' => ['camping', 'tente', 'sac', 'duvet', 'matelas', 'réchaud', 'rechaud', 'popote', 'lampe', 'gaz'],
            'randonnee' => ['rando', 'randonnée', 'randonnee', 'trek', 'trekking', 'sac', 'bâton', 'baton', 'chaussure', 'gourde'],
            'peche' => ['pêche', 'peche', 'canne', 'moulinet', 'hameçon', 'hamecon', 'leurre', 'fil', 'épuisette', 'epuisette'],
        ];

        $keywords = [];
        foreach ($synonyms as $trigger => $words) {
            if (str_contains($normalized, $trigger)) {
                $keywords = array_merge($keywords, $words);
            }
        }

        // Add user tokens (keep simple).
        $tokens = preg_split('/[^[:alnum:]\p{L}]+/u', $normalized) ?: [];
        foreach ($tokens as $token) {
            $token = trim($token);
            if ($token === '' || mb_strlen($token) < 3) {
                continue;
            }
            if (in_array($token, ['je', 'veux', 'faire', 'une', 'des', 'pour', 'avec', 'sans', 'dans', 'les', 'est', 'sur'], true)) {
                continue;
            }
            $keywords[] = $token;
        }

        $keywords = array_values(array_unique(array_filter(array_map('trim', $keywords))));

        // Limit keyword count to keep query fast.
        if (count($keywords) > 20) {
            $keywords = array_slice($keywords, 0, 20);
        }

        return $keywords;
    }

    private function guessCategorie(array $keywords): ?Categorie
    {
        // Try to map a keyword to an existing category "service".
        $categories = $this->categorieRepository->findAllAlphabetical();
        if ($categories === []) {
            return null;
        }

        foreach ($keywords as $kw) {
            $kw = mb_strtolower((string) $kw);
            foreach ($categories as $cat) {
                $service = mb_strtolower((string) ($cat->getService() ?? ''));
                if ($service !== '' && (str_contains($service, $kw) || str_contains($kw, $service))) {
                    return $cat;
                }
            }
        }

        return null;
    }
}

