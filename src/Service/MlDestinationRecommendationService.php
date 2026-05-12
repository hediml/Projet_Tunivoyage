<?php

namespace App\Service;

use App\Entity\Destination\Destination;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class MlDestinationRecommendationService
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly string $mlRecommenderBaseUrl,
    ) {
    }

    public function isAvailable(): bool
    {
        try {
            $response = $this->httpClient->request('GET', rtrim($this->mlRecommenderBaseUrl, '/') . '/health', [
                'timeout' => 1.5,
            ]);

            return 200 === $response->getStatusCode();
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * @param list<Destination> $destinations
     * @param array<string, string> $preferences
     *
     * @return array<string, mixed>
     */
    public function recommend(array $destinations, array $preferences): array
    {
        $payload = [
            'preferences' => $preferences,
            'destinations' => array_map(
                static fn (Destination $destination): array => [
                    'id' => $destination->getId(),
                    'nom' => $destination->getNom(),
                    'region' => $destination->getRegion(),
                    'ville' => $destination->getVille(),
                    'type' => $destination->getTypeDestination()?->getNom(),
                    'difficulte' => $destination->getDifficulte(),
                    'duree' => $destination->getDuree(),
                    'description' => $destination->getDescription(),
                    'note' => $destination->getNote(),
                ],
                $destinations
            ),
        ];

        try {
            $response = $this->httpClient->request('POST', rtrim($this->mlRecommenderBaseUrl, '/') . '/predict', [
                'json' => $payload,
                'timeout' => 4,
            ]);

            $data = $response->toArray(false);
            if (!is_array($data) || empty($data['available'])) {
                return [
                    'available' => false,
                    'message' => is_array($data) && isset($data['message']) ? (string) $data['message'] : 'Le moteur ML n a pas retourne de recommandation exploitable.',
                ];
            }

            return $data;
        } catch (TransportExceptionInterface|\RuntimeException $exception) {
            return [
                'available' => false,
                'message' => 'Le moteur ML local est indisponible. Lancez `py ml\\recommender_api.py` puis reessayez.',
                'debug' => $exception->getMessage(),
            ];
        }
    }
}
