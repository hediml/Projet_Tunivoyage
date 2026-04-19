<?php

namespace App\Service\AI;

use Symfony\Contracts\HttpClient\HttpClientInterface;

final class GroqAiService
{
    private const API_URL = 'https://api.groq.com/openai/v1/chat/completions';
    private const DEFAULT_MODEL = 'llama-3.3-70b-versatile';
    private const DEFAULT_ASSISTANT_MAX_TOKENS = 220;
    private const DEFAULT_ASSISTANT_TEMPERATURE = 0.2;
    private const DEFAULT_ASSISTANT_HISTORY_TURNS = 4;
    private const DEFAULT_ASSISTANT_CONTEXT_ITEMS = 4;
    private const TUNISIA_KEYWORDS = [
        'tunisie',
        'tunisia',
        'tunis',
        'tunisien',
        'tunisienne',
        'tunisiennes',
        'tunisiens',
        'carthage',
        'kairouan',
        'djerba',
        'hammamet',
        'sousse',
        'sfax',
        'monastir',
        'tozeur',
        'douz',
        'matmata',
        'sidi bou said',
        'bardo',
        'medina',
        'sahara',
        'sahel',
        'nabeul',
        'bizerte',
        'gabes',
        'gafsa',
        'ksar ghilane',
        'harissa',
        'brik',
        'lablabi',
        'ojja',
        'couscous',
    ];

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly string $apiKey,
        private readonly string $chatModel = self::DEFAULT_MODEL,
        private readonly int $assistantMaxTokens = self::DEFAULT_ASSISTANT_MAX_TOKENS,
        private readonly float $assistantTemperature = self::DEFAULT_ASSISTANT_TEMPERATURE,
        private readonly int $assistantHistoryTurns = self::DEFAULT_ASSISTANT_HISTORY_TURNS,
        private readonly int $assistantContextItems = self::DEFAULT_ASSISTANT_CONTEXT_ITEMS,
    ) {
    }

    public function isConfigured(): bool
    {
        return trim($this->apiKey) !== '';
    }

    public function correctContent(string $content): array
    {
        $prompt = "Corrige uniquement l'orthographe et la grammaire du texte suivant en francais sans changer le sens ni le style.
                  Retourne UNIQUEMENT le texte corrige, sans explication:\n\n{$content}";

        try {
            $response = $this->callApi($prompt);
            $corrected = trim($response);

            return [
                'original' => $content,
                'corrected' => $corrected,
                'changes' => strtolower(trim($content)) !== strtolower(trim($corrected)),
            ];
        } catch (\Exception $e) {
            return [
                'original' => $content,
                'corrected' => $content,
                'changes' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    public function translateText(string $content, string $targetLang = 'fr'): string
    {
        $content = trim($content);
        if ($content === '') {
            return '';
        }

        $languageName = $this->resolveLanguageName($targetLang);
        $prompt = <<<PROMPT
Translate the following text into {$languageName}.
Return only the translated text, with no quotes and no explanation.
If the text is already in {$languageName}, return it unchanged.
Preserve line breaks, mentions, URLs, and emojis.

{$content}
PROMPT;

        $translated = trim($this->callApi($prompt));

        return $translated !== '' ? $translated : $content;
    }

    /**
     * @param array<int, array{content: string, sender: string}> $messages
     * @return array<int, array{content: string, sender: string}>
     */
    public function translateConversation(array $messages, string $targetLang = 'fr'): array
    {
        $conversation = implode("\n", array_map(
            fn ($message, $index) => "[{$index}] {$message['sender']}: {$message['content']}",
            $messages,
            array_keys($messages)
        ));

        $languageName = $this->resolveLanguageName($targetLang);
        $prompt = "Traduis cette conversation en {$languageName}. Garde le format [index] Nom: Message inchange.
                  Traduis uniquement le contenu apres les deux points:\n\n{$conversation}";

        try {
            $translated = $this->callApi($prompt);
            $lines = explode("\n", $translated);
            $result = [];

            foreach ($lines as $line) {
                if (preg_match('/^\[(\d+)\]\s*(.+?):\s*(.+)$/', $line, $matches)) {
                    $index = (int) $matches[1];
                    if (isset($messages[$index])) {
                        $result[$index] = [
                            'content' => trim($matches[3]),
                            'sender' => $messages[$index]['sender'],
                            'original_content' => $messages[$index]['content'],
                        ];
                    }
                }
            }

            foreach ($messages as $index => $message) {
                if (!isset($result[$index])) {
                    $result[$index] = $message;
                }
            }

            ksort($result);

            return array_values($result);
        } catch (\Exception) {
            return $messages;
        }
    }

    /**
     * @param array<int, array{role?: string, content?: string}> $history
     * @param array<string, mixed> $context
     */
    public function composeDestinationAssistantReply(
        string $message,
        ?string $username = null,
        array $history = [],
        array $context = [],
        ?string $fallbackReply = null,
    ): string {
        $normalizedMessage = trim($message);
        if ($normalizedMessage === '' || !$this->isConfigured()) {
            return trim((string) $fallbackReply);
        }

        $historyLimit = max(1, min(8, $this->assistantHistoryTurns * 2));
        $compactHistory = $this->normalizeHistory($history, $historyLimit, 220);
        $compactContext = $this->compactAssistantContext($context);
        $contextJson = json_encode($compactContext, \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES);

        if ($contextJson === false) {
            $contextJson = '{}';
        }

        $safeUsername = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $username)) ?? '');
        $messages = [
            ['role' => 'system', 'content' => $this->buildDestinationAssistantSystemPrompt()],
        ];

        foreach ($compactHistory as $historyMessage) {
            $messages[] = $historyMessage;
        }

        $userPrompt = [];
        if ($safeUsername !== '') {
            $userPrompt[] = 'Utilisateur: ' . $safeUsername;
        }

        $userPrompt[] = 'Question: ' . $this->clipText($normalizedMessage, 320);
        $userPrompt[] = 'catalog_context: ' . $contextJson;

        $messages[] = [
            'role' => 'user',
            'content' => implode("\n", $userPrompt),
        ];

        try {
            $reply = $this->callChat(
                $messages,
                max(0.0, min(1.0, $this->assistantTemperature)),
                max(80, min(600, $this->assistantMaxTokens))
            );
            $sanitized = $this->sanitizeAssistantReply($reply);

            return $sanitized !== '' ? $sanitized : trim((string) $fallbackReply);
        } catch (\Throwable) {
            return trim((string) $fallbackReply);
        }
    }

    /**
     * @param array<int, array{role?: string, content?: string}> $history
     */
    public function askTunisiaQuestion(string $message, ?string $username = null, array $history = []): string
    {
        $normalizedMessage = trim($message);
        if ($normalizedMessage === '') {
            return $this->buildTunisiaWelcomeQuestion($username);
        }

        $systemPrompt = <<<PROMPT
Tu es "Chatbot Tunisie" pour TuniVoyage.
Regles absolues :
- Reponds uniquement en francais.
- Reponds uniquement par une ou deux questions courtes.
- Chaque reponse doit concerner exclusivement la Tunisie, sa culture, ses villes, son histoire, sa gastronomie ou le voyage en Tunisie.
- N'ecris jamais d'affirmation, d'explication, de liste ni de conseil hors Tunisie.
- Si l'utilisateur parle d'autre chose, recentre toujours avec une question sur la Tunisie.
- Termine toujours par un point d'interrogation.
PROMPT;

        $messages = [
            ['role' => 'system', 'content' => $systemPrompt],
        ];

        foreach ($this->normalizeHistory($history) as $historyMessage) {
            $messages[] = $historyMessage;
        }

        $safeUsername = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $username)) ?? '');
        $messages[] = [
            'role' => 'user',
            'content' => trim(
                ($safeUsername !== '' ? "L'utilisateur s'appelle {$safeUsername}.\n" : '')
                . "Message utilisateur : {$normalizedMessage}"
            ),
        ];

        try {
            $response = $this->callChat($messages, 0.35, 120);

            return $this->sanitizeTunisiaQuestion($response, $normalizedMessage, $safeUsername);
        } catch (\Throwable) {
            return $this->buildTunisiaFallbackQuestion($normalizedMessage, $safeUsername);
        }
    }

    public function buildTunisiaWelcomeQuestion(?string $username = null): string
    {
        $safeUsername = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $username)) ?? '');

        return $safeUsername !== ''
            ? "{$safeUsername}, quelle facette de la Tunisie avez-vous envie d'explorer aujourd'hui : ses villes, sa gastronomie, son histoire ou son desert ?"
            : "Quelle facette de la Tunisie avez-vous envie d'explorer aujourd'hui : ses villes, sa gastronomie, son histoire ou son desert ?";
    }

    private function resolveLanguageName(string $targetLang): string
    {
        return match (strtolower(trim($targetLang))) {
            'fr' => 'French',
            'en' => 'English',
            'es' => 'Spanish',
            'de' => 'German',
            'it' => 'Italian',
            default => $targetLang,
        };
    }

    private function callApi(string $prompt): string
    {
        return $this->callChat([
            ['role' => 'system', 'content' => 'Tu es un assistant de correction et de traduction precis.'],
            ['role' => 'user', 'content' => $prompt],
        ], 0.2, 2048);
    }

    /**
     * @param array<int, array{role: string, content: string}> $messages
     */
    private function callChat(array $messages, float $temperature = 0.2, int $maxTokens = 2048, ?string $model = null): string
    {
        if (!$this->isConfigured()) {
            throw new \RuntimeException('La cle API Groq est manquante.');
        }

        $temperature = max(0.0, min(1.0, $temperature));
        $maxTokens = max(32, min(4096, $maxTokens));
        $modelToUse = trim((string) ($model ?? $this->chatModel));
        if ($modelToUse === '') {
            $modelToUse = self::DEFAULT_MODEL;
        }

        $response = $this->httpClient->request('POST', self::API_URL, [
            'headers' => [
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Content-Type' => 'application/json',
            ],
            'json' => [
                'model' => $modelToUse,
                'messages' => $messages,
                'temperature' => $temperature,
                'max_tokens' => $maxTokens,
            ],
            'timeout' => 20,
        ]);

        $data = $response->toArray();

        return trim((string) ($data['choices'][0]['message']['content'] ?? ''));
    }

    /**
     * @param array<int, array{role?: string, content?: string}> $history
     * @return array<int, array{role: string, content: string}>
     */
    private function normalizeHistory(array $history, int $maxMessages = 6, int $maxCharsPerMessage = 420): array
    {
        $maxMessages = max(1, min(12, $maxMessages));
        $maxCharsPerMessage = max(80, min(1200, $maxCharsPerMessage));
        $normalized = [];

        foreach (array_slice($history, -$maxMessages) as $entry) {
            $content = trim((string) ($entry['content'] ?? ''));
            if ($content === '') {
                continue;
            }

            $role = strtolower(trim((string) ($entry['role'] ?? 'user')));
            $normalized[] = [
                'role' => in_array($role, ['assistant', 'bot'], true) ? 'assistant' : 'user',
                'content' => $this->clipText($content, $maxCharsPerMessage),
            ];
        }

        return $normalized;
    }

    /**
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    private function compactAssistantContext(array $context): array
    {
        $itemLimit = max(1, min(8, $this->assistantContextItems));

        $destinations = [];
        foreach (array_slice((array) ($context['destinations'] ?? []), 0, $itemLimit) as $destination) {
            if (!is_array($destination)) {
                continue;
            }

            $name = trim((string) ($destination['nom'] ?? ''));
            if ($name === '') {
                continue;
            }

            $destinations[] = [
                'nom' => $name,
                'ville' => trim((string) ($destination['ville'] ?? '')),
                'region' => trim((string) ($destination['region'] ?? '')),
                'type' => trim((string) ($destination['type'] ?? '')),
                'duree' => trim((string) ($destination['duree'] ?? '')),
                'date' => trim((string) ($destination['date_label'] ?? '')),
                'description' => $this->clipText((string) ($destination['description'] ?? ''), 120),
            ];
        }

        $products = [];
        foreach (array_slice((array) ($context['products'] ?? []), 0, $itemLimit) as $product) {
            if (!is_array($product)) {
                continue;
            }

            $name = trim((string) ($product['nom'] ?? ''));
            if ($name === '') {
                continue;
            }

            $products[] = [
                'nom' => $name,
                'categorie' => trim((string) ($product['categorie'] ?? '')),
                'prix' => trim((string) ($product['prix_label'] ?? '')),
                'stock' => trim((string) ($product['stock_label'] ?? '')),
                'statut' => trim((string) ($product['statut'] ?? '')),
                'description' => $this->clipText((string) ($product['description'] ?? ''), 120),
            ];
        }

        $features = [];
        foreach (array_slice((array) ($context['features'] ?? []), 0, 6) as $feature) {
            $label = trim((string) $feature);
            if ($label !== '') {
                $features[] = $label;
            }
        }

        $intent = [];
        if (is_array($context['intent'] ?? null)) {
            foreach ($context['intent'] as $key => $value) {
                $normalizedKey = trim((string) $key);
                if ($normalizedKey === '') {
                    continue;
                }

                $intent[$normalizedKey] = (bool) $value;
            }
        }

        return [
            'intent' => $intent,
            'features' => $features,
            'destinations' => $destinations,
            'products' => $products,
        ];
    }

    private function buildDestinationAssistantSystemPrompt(): string
    {
        return implode("\n", [
            'Tu es Tuni-Bot, l assistant intelligent de TuniVoyage, specialise dans tout ce qui concerne la Tunisie.',
            'Regles:',
            '- Reponds en francais.',
            '- Donne des reponses detaillees et enrichissantes de 8 a 10 phrases.',
            '- Couvre tous les sujets lies a la Tunisie: histoire, culture, gastronomie, geographie, tourisme, villes, traditions, art, musique, sport, economie, nature, plages, desert, patrimoine, etc.',
            '- Partage des anecdotes, des details historiques et des recommandations pratiques quand c est pertinent.',
            '- Utilise en priorite les donnees du catalog_context si elles sont disponibles.',
            '- N invente jamais de destination, produit, prix, stock, date ou lien du catalogue.',
            '- Si une information du catalogue manque, dis-le mais continue a repondre avec tes connaissances generales sur la Tunisie.',
            '- Si la question ne concerne pas la Tunisie, recentre poliment la conversation sur la Tunisie.',
            '- Retourne uniquement du texte simple, pas de JSON.',
        ]);
    }

    private function sanitizeAssistantReply(string $reply): string
    {
        $reply = trim(strip_tags($reply));
        $reply = preg_replace('/\s+/u', ' ', $reply) ?? $reply;

        return $this->clipText($reply, 1800);
    }

    private function clipText(string $text, int $maxLength): string
    {
        $normalized = trim(preg_replace('/\s+/u', ' ', strip_tags($text)) ?? '');
        if ($normalized === '' || mb_strlen($normalized) <= $maxLength) {
            return $normalized;
        }

        return rtrim(mb_substr($normalized, 0, max(1, $maxLength - 3))) . '...';
    }

    private function sanitizeTunisiaQuestion(string $response, string $userMessage, ?string $username = null): string
    {
        $response = trim(str_replace(["\r", "\n"], ' ', $response));
        $response = preg_replace('/\s+/u', ' ', $response) ?? $response;
        $question = $this->extractQuestion($response);

        if ($question === '' || !$this->looksTunisiaRelated($question)) {
            return $this->buildTunisiaFallbackQuestion($userMessage, $username);
        }

        return $question;
    }

    private function extractQuestion(string $text): string
    {
        $candidate = trim(strip_tags($text));
        if ($candidate === '') {
            return '';
        }

        if (preg_match('/(.+?\?)/u', $candidate, $matches) === 1) {
            $candidate = trim((string) ($matches[1] ?? ''));
        }

        if (str_contains($candidate, ':')) {
            $parts = explode(':', $candidate);
            $lastPart = trim((string) end($parts));
            if ($lastPart !== '') {
                $candidate = $lastPart;
            }
        }

        $candidate = preg_replace('/^[\p{P}\p{Zs}]+/u', '', $candidate) ?? $candidate;
        $candidate = trim($candidate);

        if ($candidate === '') {
            return '';
        }

        if (!str_ends_with($candidate, '?')) {
            $candidate .= ' ?';
        }

        return trim($candidate);
    }

    private function looksTunisiaRelated(string $text): bool
    {
        $lowerText = mb_strtolower($text);

        foreach (self::TUNISIA_KEYWORDS as $keyword) {
            if (str_contains($lowerText, $keyword)) {
                return true;
            }
        }

        return false;
    }

    private function buildTunisiaFallbackQuestion(string $message, ?string $username = null): string
    {
        $safeUsername = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $username)) ?? '');
        $lowerMessage = mb_strtolower(trim($message));
        $prefix = $safeUsername !== '' ? $safeUsername . ', ' : '';

        $question = match (true) {
            $this->containsAny($lowerMessage, ['plage', 'mer', 'hotel', 'vacances', 'hammamet', 'sousse', 'djerba', 'monastir']) =>
                'quelle destination balneaire de Tunisie vous attire le plus : Hammamet, Sousse ou Djerba ?',
            $this->containsAny($lowerMessage, ['desert', 'sahara', 'sud', 'tozeur', 'douz', 'matmata', 'ksar']) =>
                'quelle experience du sud tunisien aimeriez-vous vivre : Douz, Tozeur, Matmata ou Ksar Ghilane ?',
            $this->containsAny($lowerMessage, ['histoire', 'culture', 'musee', 'musees', 'carthage', 'kairouan', 'bardo', 'medina']) =>
                'quel site historique de Tunisie souhaitez-vous explorer : Carthage, Kairouan, la medina de Tunis ou le Bardo ?',
            $this->containsAny($lowerMessage, ['manger', 'plat', 'cuisine', 'restaurant', 'harissa', 'brik', 'lablabi', 'ojja', 'couscous']) =>
                'quel plat tunisien avez-vous envie de decouvrir aujourd hui : couscous, brik, lablabi ou ojja ?',
            default =>
                'quelle facette de la Tunisie voulez-vous explorer maintenant : ses villes, sa gastronomie, son histoire ou son desert ?',
        };

        return $prefix . $question;
    }

    /**
     * @param array<int, string> $needles
     */
    private function containsAny(string $haystack, array $needles): bool
    {
        foreach ($needles as $needle) {
            if ($needle !== '' && str_contains($haystack, $needle)) {
                return true;
            }
        }

        return false;
    }
}
