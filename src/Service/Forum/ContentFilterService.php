<?php

namespace App\Service\Forum;

use App\Repository\Forum\BadWordRepository;

class ContentFilterService
{
    /**
     * @var array<int, array{word: string, action: string}>
     */
    private array $cachedWords = [];

    private string $replacementChar = '*';

    public function __construct(
        private readonly ?BadWordRepository $badWordRepository = null,
        private readonly ?MlContentModerationService $mlContentModerationService = null,
    ) {
    }

    /**
     * Filter content using ML model for badword detection.
     *
     * Flow:
     *  1. ML model scans the message for bad words from the dataset → returns detected words + actions.
     *  2. For each detected word: block or replace with asterisks.
     *  3. Fallback to DB/dictionary if ML is unavailable.
     *
     * @return array{isClean: bool, filteredContent: string, violations: array<int, string>, action: ?string, ml?: array<string, mixed>}
     */
    public function filterContent(string $content): array
    {
        $filteredContent = $content;
        $violations = [];
        $finalAction = null;

        // ────────────────────────────────────────────────────────────
        // STEP 1 — ML model scan (primary engine)
        // ────────────────────────────────────────────────────────────
        $mlResult = null;
        if ($this->mlContentModerationService !== null) {
            $mlResult = $this->mlContentModerationService->moderate($content);
        }

        if ($mlResult !== null && $mlResult['action'] !== 'allow') {
            // ML detected bad words — process each one
            foreach ($mlResult['detected_words'] ?? [] as $detected) {
                $word = trim((string) ($detected['word'] ?? ''));
                if ($word === '') {
                    continue;
                }

                $wordAction = strtolower(trim((string) ($detected['action'] ?? 'replace')));
                $violations[] = $word;
                $finalAction = $this->pickStricterAction($finalAction, $wordAction);

                // If block → immediate return
                if ($wordAction === 'block') {
                    return [
                        'isClean' => false,
                        'filteredContent' => $content,
                        'violations' => array_values(array_unique($violations)),
                        'action' => 'block',
                        'ml' => $mlResult,
                    ];
                }

                // If replace → replace with asterisks
                if ($wordAction === 'replace') {
                    $pattern = $this->buildLeetspeakPattern($word);
                    $replacement = str_repeat($this->replacementChar, mb_strlen($word));
                    $filteredContent = (string) preg_replace($pattern, $replacement, $filteredContent);
                }
            }

            // If overall ML action is block (from strictest)
            if ($finalAction === 'block') {
                return [
                    'isClean' => false,
                    'filteredContent' => $content,
                    'violations' => array_values(array_unique($violations)),
                    'action' => 'block',
                    'ml' => $mlResult,
                ];
            }
        }

        // ────────────────────────────────────────────────────────────
        // STEP 2 — Dictionary fallback (if ML missed something or is off)
        // ────────────────────────────────────────────────────────────
        foreach ($this->getBadWords() as $badWord) {
            $word = trim((string) ($badWord['word'] ?? ''));
            if ($word === '') {
                continue;
            }

            // Skip words already caught by ML
            if (in_array($word, $violations, true)) {
                continue;
            }

            $action = $this->normalizeAction((string) ($badWord['action'] ?? 'replace'));
            $pattern = $this->buildLeetspeakPattern($word);

            if (!preg_match($pattern, $content)) {
                continue;
            }

            $violations[] = $word;
            $finalAction = $this->pickStricterAction($finalAction, $action);

            if ($finalAction === 'block') {
                return [
                    'isClean' => false,
                    'filteredContent' => $content,
                    'violations' => array_values(array_unique($violations)),
                    'action' => 'block',
                ];
            }

            if ($action === 'replace') {
                $replacement = str_repeat($this->replacementChar, mb_strlen($word));
                $filteredContent = (string) preg_replace($pattern, $replacement, $filteredContent);
            }
        }

        // ────────────────────────────────────────────────────────────
        // STEP 3 — Combine results
        // ────────────────────────────────────────────────────────────
        $isClean = $violations === [] || $finalAction === 'replace';

        return [
            'isClean' => $isClean,
            'filteredContent' => $filteredContent,
            'violations' => array_values(array_unique($violations)),
            'action' => $finalAction,
        ] + ($mlResult !== null ? ['ml' => $mlResult] : []);
    }

    public function clearCache(): void
    {
        $this->cachedWords = [];
    }

    /**
     * @return array<int, array{word: string, action: string}>
     */
    private function getBadWords(): array
    {
        if ($this->cachedWords !== []) {
            return $this->cachedWords;
        }

        $words = $this->loadWordsFromCsv();

        if ($this->badWordRepository instanceof BadWordRepository) {
            try {
                $dbWords = $this->badWordRepository->findActiveWords();
                foreach ($dbWords as $dbWord) {
                    $words[] = $dbWord;
                }
            } catch (\Throwable) {
                // Ignore DB errors
            }
        }

        $normalized = [];
        foreach ($words as $word) {
            $value = strtolower(trim((string) ($word['word'] ?? '')));
            if ($value === '') {
                continue;
            }

            $normalized[$value] = [
                'word' => $value,
                'action' => $this->normalizeAction((string) ($word['action'] ?? 'replace')),
            ];
        }

        $this->cachedWords = array_values($normalized);

        return $this->cachedWords;
    }

    /**
     * Load bad words directly from the ML CSV dataset file.
     *
     * @return array<int, array{word: string, action: string}>
     */
    private function loadWordsFromCsv(): array
    {
        $csvPath = dirname(__DIR__, 2) . '/../ml/dataset_forum_messages.csv';
        if (!file_exists($csvPath)) {
            return [];
        }

        $handle = fopen($csvPath, 'r');
        if ($handle === false) {
            return [];
        }

        $words = [];
        $header = fgetcsv($handle); // skip header

        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) < 2) {
                continue;
            }

            $word = strtolower(trim($row[0]));
            $action = strtolower(trim($row[1]));
            if ($word === '' || $action === '') {
                continue;
            }

            $words[] = ['word' => $word, 'action' => $action];
        }

        fclose($handle);

        return $words;
    }

    private function normalizeAction(string $action): string
    {
        $action = strtolower(trim($action));

        return in_array($action, ['replace', 'block', 'moderate'], true) ? $action : 'replace';
    }

    private function pickStricterAction(?string $current, string $next): string
    {
        $priority = [
            'replace' => 1,
            'moderate' => 2,
            'block' => 3,
        ];

        if ($current === null) {
            return $next;
        }

        return ($priority[$next] ?? 0) > ($priority[$current] ?? 0) ? $next : $current;
    }

    private function buildLeetspeakPattern(string $word): string
    {
        $map = [
            'a' => '[a@4]',
            'e' => '[e3]',
            'i' => '[i1!]',
            'o' => '[o0]',
            's' => '[s5\$]',
            't' => '[t7]',
            'c' => '[ck]',
        ];

        $pattern = '';
        foreach (mb_str_split(strtolower($word)) as $char) {
            if (isset($map[$char])) {
                $pattern .= $map[$char];
            } else {
                $pattern .= preg_quote($char, '/');
            }
        }

        // Use lookbehinds/lookaheads to ensure word boundaries even with punctuation
        return '/(?<![a-z0-9])' . $pattern . '(?![a-z0-9])/iu';
    }
}
