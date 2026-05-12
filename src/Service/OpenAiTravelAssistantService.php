<?php

namespace App\Service;

use App\Entity\Destination\Destination;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class OpenAiTravelAssistantService
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
    ) {
    }

    public function isConfigured(): bool
    {
        return $this->isOllamaConfigured() || '' !== trim((string) $this->getApiKey());
    }

    /**
     * @param list<Destination> $destinations
     *
     * @return array{available: bool, message?: string, recommendation?: array<string, mixed>}
     */
    public function recommendDestination(array $destinations, array $preferences): array
    {
        if (!$this->isConfigured()) {
            return [
                'available' => false,
                'message' => 'Configurez OLLAMA_BASE_URL ou OPENAI_API_KEY pour activer Travel Match AI.',
            ];
        }

        $payload = array_map(static function (Destination $destination): array {
            return [
                'id' => $destination->getId(),
                'nom' => $destination->getNom(),
                'region' => $destination->getRegion(),
                'ville' => $destination->getVille(),
                'difficulte' => $destination->getDifficulte(),
                'duree' => $destination->getDuree(),
                'description' => mb_substr((string) $destination->getDescription(), 0, 280),
                'note' => $destination->getNote(),
            ];
        }, array_slice($destinations, 0, 12));

        $prompt = sprintf(
            "Tu es un conseiller voyage expert pour TuniVoyage.\n" .
            "OBJECTIF : Analyser les preferences du client et trouver LA MEILLEURE destination possible parmi la liste fournie.\n" .
            "REGLES STRICTES :\n" .
            "- Tu dois analyser et comparer toutes les options pour eviter de toujours choisir la premiere destination de la liste.\n" .
            "- Retourne UNIQUEMENT un objet JSON valide avec les cles : destination_id, title, summary, why_it_matches et tips.\n\n" .
            "Preferences du client : %s\n" .
            "Destinations JSON : %s",
            json_encode($preferences, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        );

        try {
            $response = $this->sendRequest([
                'model' => $this->getModel(),
                'input' => [[
                    'role' => 'system',
                    'content' => [[
                        'type' => 'input_text',
                        'text' => 'Reponds uniquement avec un JSON valide.',
                    ]],
                ], [
                    'role' => 'user',
                    'content' => [[
                        'type' => 'input_text',
                        'text' => $prompt,
                    ]],
                ]],
            ]);

            $text = $this->extractText($response);
            if (!is_string($text)) {
                return [
                    'available' => false,
                    'message' => $this->extractErrorMessage($response) ?? 'La reponse AI est indisponible pour le moment.',
                ];
            }

            $decoded = json_decode($text, true);
            if (!is_array($decoded)) {
                return $this->buildFallbackRecommendation($destinations, $preferences, 'La recommandation AI n a pas pu etre interpretee.');
            }

            return [
                'available' => true,
                'recommendation' => $decoded,
            ];
        } catch (\Throwable $exception) {
            return $this->buildFallbackRecommendation($destinations, $preferences, $exception->getMessage());
        }
    }

    public function chat(string $message, array $context = []): array
    {
        if (!$this->isConfigured()) {
            return [
                'available' => false,
                'reply' => 'Ajoutez OLLAMA_BASE_URL ou OPENAI_API_KEY pour activer le chat assistant.',
            ];
        }

        $prompt = sprintf(
            "Tu es l'assistant officiel de l'agence TuniVoyage. Ton role est d'aider le client dans sa recherche de voyage.\n\n" .
            "Voici les destinations disponibles actuellement : %s\n\n" .
            "REGLES IMPORTANTES :\n" .
            "- Soit chaleureux, accueillant et professionnel.\n" .
            "- Tu DOIS recommander des destinations precises issues UNIQUEMENT du catalogue JSON fourni ci-dessus.\n" .
            "- Cite le nom exact de la destination, sa region, sa difficulte et sa duree (si disponible) lorsque tu fais une proposition.\n" .
            "- Si le client est clair sur ce qu'il veut, propose la meilleure offre avec un argument solide, evite de tourner autour du pot.\n" .
            "- Si le client donne tres peu d'informations (ex: 'bonjour', 'voyage'), pose-lui des questions pour affiner ses preferences.\n" .
            "- IMPORTANT : Utilise du **Gras** pour mettre en valeur le nom des destinations que tu recommandes.",
            json_encode($context['destinations'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        );
        
        $inputPayload = [
            [
                'role' => 'system',
                'content' => [['type' => 'input_text', 'text' => $prompt]]
            ]
        ];
        
        $history = $context['history'] ?? [];
        if (is_array($history)) {
            // Take only the last 6 messages to keep context window reasonable
            $history = array_slice($history, -6);
            foreach ($history as $hMsg) {
                if (!is_array($hMsg) || empty($hMsg['role']) || empty($hMsg['content'])) continue;
                $inputPayload[] = [
                    'role' => $hMsg['role'] === 'user' ? 'user' : 'assistant', // Ollama doesnt usually like 'system' outside first msg
                    'content' => [['type' => 'input_text', 'text' => (string) $hMsg['content']]]
                ];
            }
        }
        
        $inputPayload[] = [
            'role' => 'user',
            'content' => [['type' => 'input_text', 'text' => $message]]
        ];

        try {
            $response = $this->sendRequest([
                'model' => $this->getModel(),
                'input' => $inputPayload,
            ]);

            $text = $this->extractText($response);

            return [
                'available' => is_string($text),
                'reply' => is_string($text) ? trim($text) : ($this->extractErrorMessage($response) ?? 'Le chat assistant n a pas repondu.'),
            ];
        } catch (\Throwable $exception) {
            return [
                'available' => true,
                'reply' => $this->buildFallbackChatReply($message, $context, $exception->getMessage()),
            ];
        }
    }

    public function generateDescription(string $nom, string $region, string $difficulte): array
    {
        if (!$this->isConfigured()) {
            return [
                'available' => false,
                'description' => sprintf(
                    'Decouvrez l incroyable destination de %s situee dans la magnifique region de %s. Une experience ideale pour un niveau %s !',
                    $nom ?: 'notre selection',
                    $region ?: 'votre choix',
                    mb_strtolower($difficulte ?: 'moyen')
                ),
            ];
        }

        $prompt = sprintf(
            'Tu es un expert en tourisme pour l agence TuniVoyage. Redige un seul paragraphe de description marketing, professionnel, immersif et accrocheur (entre 40 et 80 mots) pour presenter cette destination touristique en Tunisie. Nom: "%s", Region: "%s", Difficulte: "%s". Ne retourne QUE le texte brut de la description, sans guillemets, sans titre et sans fioritures.',
            $nom,
            $region,
            $difficulte
        );

        try {
            $response = $this->sendRequest([
                'model' => $this->getModel(),
                'input' => [[
                    'role' => 'system',
                    'content' => [[
                        'type' => 'input_text',
                        'text' => 'Reponds de maniere courte et inspirante.',
                    ]],
                ], [
                    'role' => 'user',
                    'content' => [[
                        'type' => 'input_text',
                        'text' => $prompt,
                    ]],
                ]],
            ]);

            $text = $this->extractText($response);

            if (!is_string($text) || '' === trim($text)) {
                return [
                    'available' => false,
                    'description' => 'Un probleme est survenu lors de la generation de description.',
                ];
            }

            return [
                'available' => true,
                'description' => trim($text),
            ];
        } catch (\Throwable $exception) {
            return [
                'available' => false,
                'description' => sprintf(
                    'Decouvrez l incroyable destination de %s situee dans la magnifique region de %s. Une experience ideale pour un niveau %s !',
                    $nom ?: 'notre selection',
                    $region ?: 'votre choix',
                    mb_strtolower($difficulte ?: 'moyen')
                ),
            ];
        }
    }

    private function getApiKey(): ?string
    {
        return getenv('OPENAI_API_KEY') ?: $_ENV['OPENAI_API_KEY'] ?? $_SERVER['OPENAI_API_KEY'] ?? null;
    }

    private function getOllamaBaseUrl(): ?string
    {
        $baseUrl = getenv('OLLAMA_BASE_URL') ?: $_ENV['OLLAMA_BASE_URL'] ?? $_SERVER['OLLAMA_BASE_URL'] ?? null;

        return is_string($baseUrl) && '' !== trim($baseUrl) ? rtrim(trim($baseUrl), '/') : null;
    }

    private function isOllamaConfigured(): bool
    {
        return null !== $this->getOllamaBaseUrl();
    }

    private function getModel(): string
    {
        if ($this->isOllamaConfigured()) {
            $model = getenv('OLLAMA_MODEL') ?: $_ENV['OLLAMA_MODEL'] ?? $_SERVER['OLLAMA_MODEL'] ?? null;

            return is_string($model) && '' !== trim($model) ? trim($model) : 'llama3.2';
        }

        $model = getenv('OPENAI_MODEL') ?: $_ENV['OPENAI_MODEL'] ?? $_SERVER['OPENAI_MODEL'] ?? null;

        return is_string($model) && '' !== trim($model) ? $model : 'gpt-4.1-mini';
    }

    private function extractText(array $response): ?string
    {
        if (isset($response['response']) && is_string($response['response']) && '' !== trim($response['response'])) {
            return trim($response['response']);
        }

        if (isset($response['output_text']) && is_string($response['output_text']) && '' !== trim($response['output_text'])) {
            return trim($response['output_text']);
        }

        $chunks = [];
        foreach (($response['output'] ?? []) as $outputItem) {
            if (!is_array($outputItem)) {
                continue;
            }

            foreach (($outputItem['content'] ?? []) as $contentItem) {
                if (!is_array($contentItem)) {
                    continue;
                }

                $text = $contentItem['text'] ?? $contentItem['output_text'] ?? null;
                if (is_string($text) && '' !== trim($text)) {
                    $chunks[] = trim($text);
                }
            }
        }

        if ([] === $chunks) {
            return null;
        }

        return trim(implode("\n", $chunks));
    }

    private function extractErrorMessage(array $response): ?string
    {
        $message = $response['error']['message'] ?? null;

        return is_string($message) && '' !== trim($message) ? trim($message) : null;
    }

    private function sendRequest(array $payload): array
    {
        if ($this->isOllamaConfigured()) {
            return $this->sendOllamaRequest($payload);
        }

        $proxyKeys = ['HTTP_PROXY', 'HTTPS_PROXY', 'ALL_PROXY', 'http_proxy', 'https_proxy', 'all_proxy'];
        $previousValues = [];

        foreach ($proxyKeys as $key) {
            $value = getenv($key);
            $previousValues[$key] = false === $value ? null : $value;
            putenv($key);
        }

        try {
            return $this->httpClient->request('POST', 'https://api.openai.com/v1/responses', [
                'headers' => [
                    'Authorization' => 'Bearer '.$this->getApiKey(),
                    'Content-Type' => 'application/json',
                ],
                'json' => $payload,
                'timeout' => 30,
            ])->toArray(false);
        } finally {
            foreach ($previousValues as $key => $value) {
                if (null === $value) {
                    putenv($key);
                } else {
                    putenv(sprintf('%s=%s', $key, $value));
                }
            }
        }
    }

    private function sendOllamaRequest(array $payload): array
    {
        $baseUrl = $this->getOllamaBaseUrl();
        if (null === $baseUrl) {
            return ['error' => ['message' => 'OLLAMA_BASE_URL est manquant.']];
        }

        $prompt = $this->payloadToPrompt($payload);

        return $this->httpClient->request('POST', $baseUrl.'/api/generate', [
            'json' => [
                'model' => $this->getModel(),
                'prompt' => $prompt,
                'stream' => false,
            ],
            'timeout' => 12,
        ])->toArray(false);
    }

    private function payloadToPrompt(array $payload): string
    {
        $chunks = [];

        foreach (($payload['input'] ?? []) as $message) {
            if (!is_array($message)) {
                continue;
            }

            $role = strtoupper((string) ($message['role'] ?? 'USER'));
            $parts = [];

            foreach (($message['content'] ?? []) as $contentItem) {
                if (!is_array($contentItem)) {
                    continue;
                }

                $text = $contentItem['text'] ?? $contentItem['output_text'] ?? null;
                if (is_string($text) && '' !== trim($text)) {
                    $parts[] = trim($text);
                }
            }

            if ([] !== $parts) {
                $chunks[] = $role.":\n".implode("\n", $parts);
            }
        }

        return implode("\n\n", $chunks);
    }

    /**
     * @param list<Destination> $destinations
     *
     * @return array{available: bool, message: string, recommendation: array<string, mixed>}
     */
    private function buildFallbackRecommendation(array $destinations, array $preferences, ?string $reason = null): array
    {
        $selected = $this->selectDestinationByPreferences($destinations, $preferences);

        if (null === $selected) {
            return [
                'available' => false,
                'message' => 'Aucune destination disponible pour generer une recommandation pour le moment.',
                'recommendation' => [],
            ];
        }

        $summary = sprintf(
            '%s a %s est une bonne option pour un voyage %s avec une difficulte %s.',
            $selected->getNom() ?? 'Cette destination',
            $selected->getVille() ?? ($selected->getRegion() ?? 'en Tunisie'),
            mb_strtolower((string) ($preferences['duree'] ?? $selected->getDuree() ?? 'court')),
            mb_strtolower((string) ($selected->getDifficulte() ?? 'moderee'))
        );

        $why = sprintf(
            'Cette suggestion correspond a une ambiance %s et a un niveau %s, tout en restant cohérente avec la duree demandee.',
            mb_strtolower((string) ($preferences['ambiance'] ?? 'equilibree')),
            mb_strtolower((string) ($preferences['niveau'] ?? 'modere'))
        );

        $tips = sprintf(
            'Consultez la fiche de %s pour verifier la date de voyage, la region et lancer la reservation.',
            $selected->getNom() ?? 'la destination'
        );

        if (is_string($reason) && '' !== trim($reason)) {
            $tips .= ' Mode local intelligent active.';
        }

        return [
            'available' => true,
            'message' => 'Mode local intelligent active.',
            'recommendation' => [
                'destination_id' => $selected->getId(),
                'title' => $selected->getNom() ?? 'Suggestion TuniVoyage',
                'summary' => $summary,
                'why_it_matches' => $why,
                'tips' => $tips,
            ],
        ];
    }

    private function buildFallbackChatReply(string $message, array $context = [], ?string $reason = null): string
    {
        $normalized = mb_strtolower(trim($message));
        $destinations = $context['destinations'] ?? [];
        $history = $context['history'] ?? [];

        if (!is_array($destinations) || [] === $destinations) {
            return 'Je vous conseille de consulter la liste des destinations pour trouver la meilleure option.';
        }

        $isGreeting = str_starts_with($normalized, 'salut') || str_starts_with($normalized, 'bonjour') || $normalized === 'coucou';
        
        $hasKeywords = preg_match('/(natu|spor|relax|aven|calm|diff|faci|plag|sud|nord|djerba|sousse|jebel|jour)/i', $normalized) === 1;
        
        // Define if it is the very first message of the conversation
        $isFirstMessage = !is_array($history) || count($history) <= 2; // user's current message + 1 previous max
        
        $isVague = $isFirstMessage && strlen($normalized) < 10 && !$isGreeting && !$hasKeywords && !str_contains($normalized, 'cherche') && !str_contains($normalized, 'voyage');

        if ($isGreeting || $isVague) {
            return "Bonjour ! Je suis l'assistant de TuniVoyage. Que recherchez-vous comme type de séjour ? (Plutôt nature, aventure, sportif ou relax ?)";
        }

        $preferenceHints = [
            'duree' => preg_match('/(2|deux)/i', $normalized) ? '2-3 jours' : null,
            'niveau' => preg_match('/(facil|simmple)/i', $normalized) ? 'Facile' : (preg_match('/(sport|sprot|difficil|dur|physiq)/i', $normalized) ? 'Sportif' : 'Modere'),
            'ambiance' => preg_match('/(calme|relax|repos|plag|mer|ilet|sabl)/i', $normalized) ? 'Relax' : (preg_match('/(aventur|desert|sud|explo|sahar)/i', $normalized) ? 'Aventure' : (preg_match('/(natur|fore|bois|arbre|verd|camp|nord)/i', $normalized) ? 'Nature' : 'Generique')),
        ];

        $best = $this->selectArrayDestinationByPreferences($destinations, $preferenceHints, $normalized, $history);
        if (null === $best) {
            return 'Je n\'ai pas trouvé de correspondance exacte, mais je vous suggère de parcourir nos offres de voyages.';
        }

        $templates = [
            "Je vous conseille **%s** à %s. C'est une superbe option pour %s avec une difficulté %s. Qu'en dites-vous ?",
            "Avez-vous pensé à la destination **%s** (%s) ? C'est un excellent choix pour %s (Niveau : %s).",
            "Pour votre recherche, **%s** dans la région de %s est l'offre parfaite pour %s ! (Difficulté : %s).",
            "C'est noté ! Je vous invite à découvrir **%s** à %s. Idéal pour %s avec un niveau %s."
        ];
        $template = $templates[array_rand($templates)];

        $reply = sprintf(
            $template,
            $best['nom'] ?? 'notre sélection',
            $best['ville'] ?? ($best['region'] ?? 'Tunisie'),
            $preferenceHints['duree'] ? 'un séjour de '.$preferenceHints['duree'] : 'votre profil',
            mb_strtolower((string) ($best['difficulte'] ?? 'modérée'))
        );

        return $reply;
    }

    /**
     * @param list<Destination> $destinations
     */
    private function selectDestinationByPreferences(array $destinations, array $preferences): ?Destination
    {
        if ([] === $destinations) {
            return null;
        }

        $scored = [];
        foreach ($destinations as $destination) {
            $score = 0;
            $difficulty = mb_strtolower((string) $destination->getDifficulte());
            $duration = mb_strtolower((string) $destination->getDuree());
            $description = mb_strtolower((string) $destination->getDescription());
            $preferenceLevel = mb_strtolower((string) ($preferences['niveau'] ?? ''));
            $preferenceDuration = mb_strtolower((string) ($preferences['duree'] ?? ''));
            $ambiance = mb_strtolower((string) ($preferences['ambiance'] ?? ''));

            if (str_contains($preferenceLevel, 'facile') && str_contains($difficulty, 'facile')) {
                $score += 3;
            } elseif ((str_contains($preferenceLevel, 'sport') || str_contains($preferenceLevel, 'difficile')) && str_contains($difficulty, 'difficile')) {
                $score += 3;
            } elseif (str_contains($difficulty, 'mod')) {
                $score += 2;
            }

            if ('' !== $preferenceDuration && '' !== $duration && str_contains($duration, mb_substr($preferenceDuration, 0, 1))) {
                $score += 2;
            }

            if (str_contains($ambiance, 'relax') && (str_contains($description, 'plage') || str_contains($description, 'calme'))) {
                $score += 2;
            } elseif (str_contains($ambiance, 'nature') && (str_contains($description, 'nature') || str_contains($description, 'randon'))) {
                $score += 2;
            } elseif (str_contains($ambiance, 'aventure') && (str_contains($description, 'aventure') || str_contains($difficulty, 'difficile'))) {
                $score += 2;
            }

            $score += (int) round((float) ($destination->getNote() ?? 0));
            $scored[] = ['score' => $score, 'destination' => $destination];
        }

        usort($scored, static fn (array $a, array $b): int => $b['score'] <=> $a['score']);

        return $scored[0]['destination'] ?? $destinations[0];
    }

    /**
     * @param array<int, array<string, mixed>> $destinations
     */
    private function selectArrayDestinationByPreferences(array $destinations, array $preferences, string $normalizedMessage = '', array $history = []): ?array
    {
        if ([] === $destinations) {
            return null;
        }

        $scored = [];
        foreach ($destinations as $destination) {
            if (!is_array($destination)) {
                continue;
            }

            $score = 0.0;
            $difficulty = mb_strtolower((string) ($destination['difficulte'] ?? ''));
            $name = mb_strtolower((string) ($destination['nom'] ?? ''));
            $region = mb_strtolower((string) ($destination['region'] ?? ''));
            
            $level = mb_strtolower((string) ($preferences['niveau'] ?? ''));
            $ambiance = mb_strtolower((string) ($preferences['ambiance'] ?? ''));
            $desc = mb_strtolower((string) ($destination['description'] ?? ''));

            if (str_contains($level, 'facile') && str_contains($difficulty, 'facile')) {
                $score += 3.0;
            } elseif ((str_contains($level, 'sport') || str_contains($level, 'difficile')) && str_contains($difficulty, 'difficile')) {
                $score += 3.0;
            }

            if (str_contains($ambiance, 'nature') && (str_contains($name, 'jebel') || str_contains($region, 'nord') || str_contains($region, 'ain') || str_contains($desc, 'forêt') || str_contains($desc, 'forest') || str_contains($desc, 'arbre') || str_contains($desc, 'nature'))) {
                $score += 4.0;
            }
            if (str_contains($ambiance, 'relax') && (str_contains($name, 'plage') || str_contains($region, 'sousse') || str_contains($region, 'djerba') || str_contains($desc, 'mer') || str_contains($desc, 'sable'))) {
                $score += 4.0;
            }
            if (str_contains($ambiance, 'aventure') && (str_contains($name, 'sahara') || str_contains($region, 'sud') || str_contains($region, 'tozeur') || str_contains($desc, 'désert') || str_contains($desc, 'dune') || str_contains($desc, 'bivouac'))) {
                $score += 4.0;
            }

            // Word-by-word general match (handles user typos partially if they typed a location name)
            if ('' !== $normalizedMessage) {
                // Basic matching for 'fore' (catches foret, forestiere, forestre)
                if (str_contains($normalizedMessage, 'fore') && (str_contains($desc, 'for') || str_contains($name, 'for') || str_contains($region, 'nord'))) {
                    $score += 8.0; 
                }
                
                if ('' !== $name && str_contains($normalizedMessage, $name)) $score += 5.0;
                if ('' !== $region && str_contains($normalizedMessage, $region)) $score += 4.0;
            }

            // Break ties using the destination's Note (Rating) - keep it under 1.0 so it never overrides keyword matches
            $note = (float) ($destination['note'] ?? 0);
            $score += ($note * 0.1);

            // Avoid repeating the same destination recently mentioned in chat history
            if (!empty($history)) {
                $lastReply = mb_strtolower((string) ($history[count($history)-1]['content'] ?? ''));
                if (str_contains($lastReply, $name)) {
                    $score -= 10.0; // Heavily penalize to force variety!
                }
            }

            $scored[] = ['score' => $score, 'destination' => $destination];
        }

        if ([] === $scored) {
            return null;
        }

        // Sort by score descending
        usort($scored, static fn (array $a, array $b): int => $b['score'] <=> $a['score']);
        
        // Pick randomly among the top elements if there is a tie
        $maxScore = $scored[0]['score'];
        // Use a small epsilon for float comparison
        $topScoring = array_filter($scored, static fn(array $item) => abs($item['score'] - $maxScore) < 0.01);
        
        // array_rand behavior is deterministic and avoids bias towards array index 0
        $randomKey = array_rand($topScoring);

        return $topScoring[$randomKey]['destination'];
    }
}
