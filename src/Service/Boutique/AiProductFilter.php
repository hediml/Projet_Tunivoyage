<?php

declare(strict_types=1);

namespace App\Service\Boutique;

use App\Repository\Boutique\MaterielRepository;
use App\Service\AI\OllamaService;

final class AiProductFilter
{
    public function __construct(
        private readonly MaterielRepository $materielRepository,
        private readonly OllamaService $ollama,
    ) {}

    /**
     * @return array{ids: int[], model: string, raw: string}
     */
    public function filterProductIds(string $userIntent, int $limit = 24): array
    {
        $intent = trim($userIntent);
        if ($intent === '') {
            return ['ids' => [], 'model' => '', 'raw' => ''];
        }

        $allProducts = $this->materielRepository->findByFilters(null, null, true);

        $constraints = $this->extractConstraints($intent);
        $keywords = $this->extractKeywords($intent);
        $products = $this->prefilterProducts($allProducts, $keywords, $constraints['persons']);

        $dataset = array_map(static function ($product): array {
            return [
                'id' => (int) $product->getId(),
                'nom' => (string) ($product->getNom() ?? ''),
                'categorie' => $product->getCategorie() ? (string) ($product->getCategorie()->getService() ?? '') : '',
                'description' => (string) ($product->getDescription() ?? ''),
                'quantite' => (int) ($product->getQuantite() ?? 0),
            ];
        }, $products);

        $system = $this->buildSystemPrompt($limit, $constraints);

        $user = json_encode([
            'intention' => $intent,
            'contraintes' => $constraints,
            'mots_cles' => $keywords,
            'produits' => $dataset,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $result = $this->ollama->chat((string) $user, $system);
        $raw = trim($result['content'] ?? '');

        $json = $this->extractJsonObject($raw) ?? $this->extractJsonCodeBlock($raw);
        $decoded = is_string($json) ? json_decode($json, true) : null;
        $ids = [];

        if (is_array($decoded) && isset($decoded['ids']) && is_array($decoded['ids'])) {
            foreach ($decoded['ids'] as $id) {
                $id = (int) $id;
                if ($id > 0) {
                    $ids[] = $id;
                }
            }
        }

        $ids = array_values(array_unique($ids));

        // Ensure ids exist in the provided candidate set.
        $allowed = array_fill_keys(array_map(static fn ($p): int => (int) $p->getId(), $products), true);
        $ids = array_values(array_filter($ids, static fn (int $id): bool => isset($allowed[$id])));

        // If user asked for "2 personnes", try to keep only matching ones if we can.
        if ($constraints['persons'] !== null && $ids !== []) {
            $matching = [];
            foreach ($products as $p) {
                $pid = (int) $p->getId();
                if (!in_array($pid, $ids, true)) {
                    continue;
                }
                if ($this->matchesPersons((string) ($p->getNom() ?? ''), (string) ($p->getDescription() ?? ''), $constraints['persons'])) {
                    $matching[] = $pid;
                }
            }
            if ($matching !== []) {
                $ids = $matching;
            }
        }

        if (count($ids) > $limit) {
            $ids = array_slice($ids, 0, $limit);
        }

        return [
            'ids' => $ids,
            'model' => (string) ($result['model'] ?? ''),
            'raw' => $raw,
        ];
    }

    private function extractJsonObject(string $text): ?string
    {
        $text = trim($text);
        if ($text === '') {
            return null;
        }

        if (str_starts_with($text, '{') && str_ends_with($text, '}')) {
            return $text;
        }

        $start = strpos($text, '{');
        $end = strrpos($text, '}');
        if ($start === false || $end === false || $end <= $start) {
            return null;
        }

        return substr($text, $start, $end - $start + 1);
    }

    private function extractJsonCodeBlock(string $text): ?string
    {
        // ```json { ... } ```
        if (preg_match('/```json\\s*(\\{.*?\\})\\s*```/is', $text, $m)) {
            return trim((string) $m[1]);
        }

        // ``` { ... } ```
        if (preg_match('/```\\s*(\\{.*?\\})\\s*```/is', $text, $m)) {
            return trim((string) $m[1]);
        }

        return null;
    }

    /**
     * @return array{persons: int|null}
     */
    private function extractConstraints(string $intent): array
    {
        $normalized = mb_strtolower($intent);

        $wordToNumber = [
            'une' => 1,
            'un' => 1,
            'deux' => 2,
            'trois' => 3,
            'quatre' => 4,
            'cinq' => 5,
            'six' => 6,
        ];

        $persons = null;

        if (preg_match('/\\b(\\d{1,2})\\s*(personnes?|pers\\.?|places?|p)\\b/u', $normalized, $m)) {
            $persons = (int) $m[1];
        } else {
            foreach ($wordToNumber as $word => $num) {
                if (preg_match('/\\b' . preg_quote($word, '/') . '\\s*(personnes?|pers\\.?|places?)\\b/u', $normalized)) {
                    $persons = $num;
                    break;
                }
            }
        }

        if ($persons !== null && ($persons < 1 || $persons > 12)) {
            $persons = null;
        }

        return [
            'persons' => $persons,
        ];
    }

    /**
     * @return string[]
     */
    private function extractKeywords(string $intent): array
    {
        $text = mb_strtolower(trim($intent));

        $synonyms = [
            // camping
            'camping' => ['camping', 'tente', 'duvet', 'sac', 'matelas', 'réchaud', 'rechaud', 'gaz', 'lampe', 'popote'],
            // chasse
            'chasse' => ['chasse', 'fusil', 'carabine', 'cartouche', 'munitions', 'camouflage', 'camo', 'jumelles', 'lampe'],
            // rando
            'rando' => ['rando', 'randonnée', 'randonnee', 'trek', 'trekking', 'bâton', 'baton', 'gourde', 'sac'],
            // pêche
            'peche' => ['pêche', 'peche', 'canne', 'moulinet', 'leurre', 'hameçon', 'hamecon', 'fil'],
        ];

        $keywords = [];
        foreach ($synonyms as $trigger => $words) {
            if (str_contains($text, $trigger)) {
                $keywords = array_merge($keywords, $words);
            }
        }

        $tokens = preg_split('/[^[:alnum:]\p{L}]+/u', $text) ?: [];
        $stop = ['je', 'veux', 'faire', 'une', 'un', 'des', 'pour', 'avec', 'sans', 'dans', 'les', 'la', 'le', 'de', 'du', 'et', 'a', 'à'];

        foreach ($tokens as $t) {
            $t = trim($t);
            if ($t === '' || mb_strlen($t) < 3) {
                continue;
            }
            if (in_array($t, $stop, true)) {
                continue;
            }
            $keywords[] = $t;
        }

        $keywords = array_values(array_unique($keywords));
        if (count($keywords) > 24) {
            $keywords = array_slice($keywords, 0, 24);
        }

        return $keywords;
    }

    /**
     * @param array<\App\Entity\Boutique\Materiel> $allProducts
     * @return array<\App\Entity\Boutique\Materiel>
     */
    private function prefilterProducts(array $allProducts, array $keywords, ?int $persons): array
    {
        if ($allProducts === []) {
            return [];
        }

        // If no keywords, keep a small recent subset to avoid sending everything.
        if ($keywords === []) {
            return array_slice($allProducts, 0, 50);
        }

        $scored = [];
        foreach ($allProducts as $p) {
            $hay = mb_strtolower(trim((string) ($p->getNom() ?? '') . ' ' . (string) ($p->getDescription() ?? '') . ' ' . ($p->getCategorie() ? (string) ($p->getCategorie()->getService() ?? '') : '')));
            $score = 0;
            foreach ($keywords as $kw) {
                if ($kw === '') {
                    continue;
                }
                if (str_contains($hay, mb_strtolower($kw))) {
                    $score++;
                }
            }

            if ($persons !== null && $this->matchesPersons((string) ($p->getNom() ?? ''), (string) ($p->getDescription() ?? ''), $persons)) {
                $score += 3;
            }

            if ($score > 0) {
                $scored[] = ['score' => $score, 'p' => $p];
            }
        }

        usort($scored, static fn (array $a, array $b): int => ($b['score'] <=> $a['score']));

        // Keep top N candidates to reduce hallucinations and improve relevance.
        $candidates = array_map(static fn (array $row) => $row['p'], array_slice($scored, 0, 60));

        // If nothing matched, fallback to recent subset (so model can still choose).
        return $candidates !== [] ? $candidates : array_slice($allProducts, 0, 50);
    }

    private function matchesPersons(string $nom, string $description, int $persons): bool
    {
        $text = mb_strtolower($nom . ' ' . $description);

        // Common patterns: "2 personnes", "2p", "2 places", "2-personnes"
        if (preg_match('/\\b' . preg_quote((string) $persons, '/') . '\\s*(personnes?|pers\\.?|places?|p)\\b/u', $text)) {
            return true;
        }

        // French words
        $map = [1 => 'un', 2 => 'deux', 3 => 'trois', 4 => 'quatre', 5 => 'cinq', 6 => 'six'];
        if (isset($map[$persons]) && preg_match('/\\b' . $map[$persons] . '\\s*(personnes?|places?)\\b/u', $text)) {
            return true;
        }

        return false;
    }

    /**
     * @param array{persons: int|null} $constraints
     */
    private function buildSystemPrompt(int $limit, array $constraints): string
    {
        $persons = $constraints['persons'] ?? null;
        $personsLine = $persons ? "- Contrainte: {$persons} personne(s) (si possible, privilégie les produits qui le mentionnent explicitement).\n" : '';

        return <<<SYS
Tu es un assistant de filtrage produit pour une boutique.
Objectif: choisir les produits les plus pertinents selon l'intention.

Règles STRICTES:
- Tu dois choisir uniquement des ids présents dans la liste fournie.
- Si tu n'es pas sûr, retourne moins d'ids (mieux vaut 3 bons ids que 20 mauvais).
- Ne devine pas des produits inexistants.
- Réponds UNIQUEMENT avec un JSON valide exactement sous la forme: {"ids":[1,2,3]}
- Maximum {$limit} ids.
{$personsLine}
SYS;
    }
}
