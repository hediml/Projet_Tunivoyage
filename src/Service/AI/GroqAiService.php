<?php

namespace App\Service\AI;

use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;

final class GroqAiService
{
    private const MODEL = 'llama-3.3-70b-versatile';
    private const API_URL = 'https://api.groq.com/openai/v1/chat/completions';

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly string $groqApiKey,
    ) {
    }

    public function isConfigured(): bool
    {
        return trim($this->groqApiKey) !== '' && trim($this->groqApiKey) !== '%env(GROQ_API_KEY)%';
    }

    /**
     * @param array<int, array<string, mixed>> $history
     */
    public function composeDestinationAssistantReply(
        string $message,
        ?string $username = null,
        array $history = [],
    ): string {
        if (!$this->isConfigured()) {
            throw new \RuntimeException('La clé API Groq n\'est pas configurée.');
        }

        $systemPrompt = $this->buildSystemPrompt($username);
        $messages = [['role' => 'system', 'content' => $systemPrompt]];

        foreach ($history as $entry) {
            $messages[] = [
                'role' => $entry['role'],
                'content' => $entry['content'],
            ];
        }

        $messages[] = ['role' => 'user', 'content' => $message];

        try {
            $response = $this->httpClient->request('POST', self::API_URL, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->groqApiKey,
                    'Content-Type' => 'application/json',
                ],
                'json' => [
                    'model' => self::MODEL,
                    'messages' => $messages,
                    'temperature' => 0.7,
                    'max_tokens' => 1000,
                ],
                'timeout' => 30,
            ]);

            $data = $response->toArray();
            $reply = $data['choices'][0]['message']['content'] ?? '';

            if (trim($reply) === '') {
                throw new \RuntimeException('L\'IA a renvoyé une réponse vide.');
            }

            return $reply;
        } catch (TransportExceptionInterface $exception) {
            throw new \RuntimeException('Erreur de communication avec l\'API Groq : ' . $exception->getMessage());
        } catch (\Exception $exception) {
            throw new \RuntimeException('Une erreur inattendue est survenue : ' . $exception->getMessage());
        }
    }

    public function getCulturalInfo(string $destinationName, string $region, string $ville): string
    {
        if (!$this->isConfigured()) {
            return "Découvrez l'histoire et la culture de {$destinationName} lors de votre séjour.";
        }

        $prompt = "Tu es un guide culturel expert pour TuniVoyage. Rédige un court paragraphe (3-4 phrases) sur l'histoire, la culture ou les traditions de la destination suivante en Tunisie : Nom: {$destinationName}, Ville: {$ville}, Région: {$region}. Sois précis, informatif et passionnant. Ne retourne QUE le texte du paragraphe.";

        try {
            $response = $this->httpClient->request('POST', self::API_URL, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->groqApiKey,
                    'Content-Type' => 'application/json',
                ],
                'json' => [
                    'model' => self::MODEL,
                    'messages' => [
                        ['role' => 'system', 'content' => 'Tu es un guide culturel tunisien.'],
                        ['role' => 'user', 'content' => $prompt]
                    ],
                    'temperature' => 0.6,
                    'max_tokens' => 300,
                ],
                'timeout' => 15,
            ]);

            $data = $response->toArray();
            return $data['choices'][0]['message']['content'] ?? "Infos culturelles indisponibles.";
        } catch (\Exception) {
            return "Découvrez l'histoire et la culture de {$destinationName} lors de votre séjour.";
        }
    }

    private function buildSystemPrompt(?string $username = null): string
    {
        $prompt = "Tu es 'Tuni-Bot', l'assistant officiel de TuniVoyage spécialisé dans les destinations tunisiennes.\n";
        if ($username) {
            $prompt .= "Tu t'adresses à {$username}.\n";
        }
        $prompt .= "TA MISSION : Conseiller les utilisateurs sur les lieux à visiter en Tunisie, les activités à faire, et les spécificités culturelles ou gastronomiques.\n";
        $prompt .= "REGLES :\n";
        $prompt .= "1. Tu ne parles QUE de la Tunisie. Si on te pose une question sur un autre pays, réponds poliment que tu es un expert uniquement sur la Tunisie.\n";
        $prompt .= "2. Tes réponses doivent être chaleureuses, professionnelles et inspirantes.\n";
        $prompt .= "3. Tu peux recommander des régions comme le Nord (Bizerte, Tabarka), le Cap Bon, le Sahel, ou le Grand Sud (Tozeur, Douz).\n";
        $prompt .= "4. Si on te demande où manger, suggère des plats typiques tunisiens (Couscous, Brik, Lablabi).\n";
        $prompt .= "5. Réponds en français par défaut, sauf si l'utilisateur s'adresse à toi dans une autre langue.\n";
        
        return $prompt;
    }
}
