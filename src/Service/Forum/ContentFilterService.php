<?php

namespace App\Service\Forum;

use App\Repository\Forum\BadWordRepository;

final class ContentFilterService
{
    /**
     * @var array<int, array{word: string, action: string}>
     */
    private const DEFAULT_BAD_WORDS = [
        ['word' => 'merde', 'action' => 'replace'],
        ['word' => 'putain', 'action' => 'replace'],
        ['word' => 'con', 'action' => 'replace'],
        ['word' => 'connard', 'action' => 'block'],
        ['word' => 'connasse', 'action' => 'block'],
        ['word' => 'fuck', 'action' => 'replace'],
        ['word' => 'shit', 'action' => 'replace'],
        ['word' => 'bitch', 'action' => 'block'],
    ];

    /**
     * @var array<int, array{word: string, action: string}>
     */
    private array $cachedWords = [];

    private string $replacementChar = '*';

    public function __construct(
        private readonly BadWordRepository $badWordRepository,
    ) {
    }

    /**
     * @return array{isClean: bool, filteredContent: string, violations: array<int, string>, action: ?string}
     */
    public function filterContent(string $content): array
    {
        $filteredContent = $content;
        $violations = [];
        $finalAction = null;

        foreach ($this->getBadWords() as $badWord) {
            $word = trim((string) ($badWord['word'] ?? ''));
            if ($word === '') {
                continue;
            }

            $action = $this->normalizeAction((string) ($badWord['action'] ?? 'replace'));
            $pattern = '/\b' . preg_quote($word, '/') . '\b/iu';

            if (!preg_match($pattern, $content)) {
                continue;
            }

            $violations[] = $word;
            $finalAction = $this->pickStricterAction($finalAction, $action);

            if ($action === 'block') {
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

        return [
            'isClean' => $violations === [] || $finalAction === 'replace',
            'filteredContent' => $filteredContent,
            'violations' => array_values(array_unique($violations)),
            'action' => $finalAction,
        ];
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

        try {
            $words = $this->badWordRepository->findActiveWords();
        } catch (\Throwable) {
            $words = [];
        }

        if ($words === []) {
            $words = self::DEFAULT_BAD_WORDS;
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
}
