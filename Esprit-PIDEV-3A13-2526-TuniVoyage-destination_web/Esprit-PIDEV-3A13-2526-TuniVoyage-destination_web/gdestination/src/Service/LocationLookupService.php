<?php

namespace App\Service;

use Symfony\Contracts\HttpClient\HttpClientInterface;

class LocationLookupService
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
    ) {
    }

    public function geocodeDestination(string $adresse, string $ville, string $region): ?array
    {
        $query = trim(implode(', ', array_filter([$adresse, $ville, $region, 'Tunisia'])));

        return $this->searchOne($query);
    }

    public function searchOne(string $query): ?array
    {
        $results = $this->search($query, 1);

        return $results[0] ?? null;
    }

    /**
     * @return array<int, array{label: string, latitude: float, longitude: float}>
     */
    public function search(string $query, int $limit = 5): array
    {
        $query = trim($query);
        if ('' === $query) {
            return [];
        }

        $response = $this->httpClient->request('GET', 'https://nominatim.openstreetmap.org/search', [
            'query' => [
                'q' => $query,
                'format' => 'jsonv2',
                'addressdetails' => 1,
                'limit' => $limit,
            ],
            'headers' => [
                'User-Agent' => 'TuniVoyage/1.0',
                'Accept' => 'application/json',
            ],
        ]);

        $data = $response->toArray(false);
        if (!is_array($data)) {
            return [];
        }

        $results = [];
        foreach ($data as $row) {
            if (!isset($row['display_name'], $row['lat'], $row['lon'])) {
                continue;
            }

            $results[] = [
                'label' => (string) $row['display_name'],
                'latitude' => (float) $row['lat'],
                'longitude' => (float) $row['lon'],
            ];
        }

        return $results;
    }
}
