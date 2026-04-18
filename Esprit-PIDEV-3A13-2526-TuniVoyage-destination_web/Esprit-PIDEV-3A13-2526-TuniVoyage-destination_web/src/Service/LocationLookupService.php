<?php

namespace App\Service;

use Symfony\Contracts\HttpClient\HttpClientInterface;

class LocationLookupService
{
    private const TUNISIA_FALLBACKS = [
        'tunisia' => ['label' => 'Tunisia', 'latitude' => 33.8869, 'longitude' => 9.5375],
        'tunis' => ['label' => 'Tunis, Tunisia', 'latitude' => 36.8065, 'longitude' => 10.1815],
        'grand tunis' => ['label' => 'Grand Tunis, Tunisia', 'latitude' => 36.8065, 'longitude' => 10.1815],
        'cap bon' => ['label' => 'Cap Bon, Tunisia', 'latitude' => 36.7281, 'longitude' => 10.7376],
        'nabeul' => ['label' => 'Nabeul, Tunisia', 'latitude' => 36.4561, 'longitude' => 10.7376],
        'hammamet' => ['label' => 'Hammamet, Tunisia', 'latitude' => 36.4000, 'longitude' => 10.6167],
        'sousse' => ['label' => 'Sousse, Tunisia', 'latitude' => 35.8256, 'longitude' => 10.6411],
        'monastir' => ['label' => 'Monastir, Tunisia', 'latitude' => 35.7770, 'longitude' => 10.8262],
        'mahdia' => ['label' => 'Mahdia, Tunisia', 'latitude' => 35.5047, 'longitude' => 11.0622],
        'sahel' => ['label' => 'Sahel, Tunisia', 'latitude' => 35.6500, 'longitude' => 10.7500],
        'sfax' => ['label' => 'Sfax, Tunisia', 'latitude' => 34.7406, 'longitude' => 10.7603],
        'kairouan' => ['label' => 'Kairouan, Tunisia', 'latitude' => 35.6781, 'longitude' => 10.0963],
        'centre' => ['label' => 'Centre, Tunisia', 'latitude' => 35.2000, 'longitude' => 9.8000],
        'centre ouest' => ['label' => 'Centre Ouest, Tunisia', 'latitude' => 35.1000, 'longitude' => 8.9000],
        'zaghouan' => ['label' => 'Zaghouan, Tunisia', 'latitude' => 36.4029, 'longitude' => 10.1429],
        'jebel ressas' => ['label' => 'Jebel Ressas, Tunisia', 'latitude' => 36.6500, 'longitude' => 10.3167],
        'bizerte' => ['label' => 'Bizerte, Tunisia', 'latitude' => 37.2744, 'longitude' => 9.8739],
        'beja' => ['label' => 'Beja, Tunisia', 'latitude' => 36.7256, 'longitude' => 9.1817],
        'jendouba' => ['label' => 'Jendouba, Tunisia', 'latitude' => 36.5011, 'longitude' => 8.7802],
        'ain draham' => ['label' => 'Ain Draham, Tunisia', 'latitude' => 36.7778, 'longitude' => 8.6833],
        'tabarka' => ['label' => 'Tabarka, Tunisia', 'latitude' => 36.9544, 'longitude' => 8.7580],
        'nord est' => ['label' => 'Nord-Est, Tunisia', 'latitude' => 36.8000, 'longitude' => 10.3000],
        'nord ouest' => ['label' => 'Nord-Ouest, Tunisia', 'latitude' => 36.7000, 'longitude' => 8.9000],
        'tozeur' => ['label' => 'Tozeur, Tunisia', 'latitude' => 33.9197, 'longitude' => 8.1335],
        'douz' => ['label' => 'Douz, Tunisia', 'latitude' => 33.4598, 'longitude' => 9.0203],
        'djerba' => ['label' => 'Djerba, Tunisia', 'latitude' => 33.8076, 'longitude' => 10.8451],
        'ile de djerba' => ['label' => 'Djerba, Tunisia', 'latitude' => 33.8076, 'longitude' => 10.8451],
        'medenine' => ['label' => 'Medenine, Tunisia', 'latitude' => 33.3549, 'longitude' => 10.5055],
        'tataouine' => ['label' => 'Tataouine, Tunisia', 'latitude' => 32.9297, 'longitude' => 10.4518],
        'gabes' => ['label' => 'Gabes, Tunisia', 'latitude' => 33.8815, 'longitude' => 10.0982],
        'kebili' => ['label' => 'Kebili, Tunisia', 'latitude' => 33.7044, 'longitude' => 8.9690],
        'sud' => ['label' => 'Sud, Tunisia', 'latitude' => 33.5000, 'longitude' => 9.5000],
        'sud est' => ['label' => 'Sud-Est, Tunisia', 'latitude' => 33.2000, 'longitude' => 10.5000],
        'sud ouest' => ['label' => 'Sud-Ouest, Tunisia', 'latitude' => 33.9000, 'longitude' => 8.5000],
    ];

    public function __construct(
        private readonly HttpClientInterface $httpClient,
    ) {
    }

    public function geocodeDestination(string $adresse, string $ville, string $region): ?array
    {
        $queries = array_values(array_filter([
            $this->buildQuery([$adresse, $ville, $region, 'Tunisia']),
            $this->buildQuery([$ville, $region, 'Tunisia']),
            $this->buildQuery([$adresse, $ville, 'Tunisia']),
            $this->buildQuery([$ville, 'Tunisia']),
            $this->buildQuery([$region, 'Tunisia']),
        ]));

        foreach (array_unique($queries) as $query) {
            $location = $this->searchOne($query);
            if (null !== $location) {
                return $location;
            }
        }

        return $this->findLocalFallback([$adresse, $ville, $region]);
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

        try {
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
                'timeout' => 15,
            ]);

            $data = $response->toArray(false);
        } catch (\Throwable) {
            return [];
        }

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

        if ([] === $results) {
            $fallback = $this->findLocalFallback([$query]);

            return null !== $fallback ? [$fallback] : [];
        }

        return $results;
    }

    /**
     * @param array<int, string> $parts
     */
    private function buildQuery(array $parts): string
    {
        $clean = array_values(array_filter(array_map(static fn (string $value): string => trim($value), $parts)));

        return trim(implode(', ', $clean));
    }

    /**
     * @param array<int, string> $candidates
     */
    private function findLocalFallback(array $candidates): ?array
    {
        foreach ($candidates as $candidate) {
            $normalized = $this->normalizeKey($candidate);
            if ('' === $normalized) {
                continue;
            }

            $tokens = array_values(array_filter(array_map('trim', explode(' ', $normalized))));
            $segments = array_values(array_filter(array_map('trim', preg_split('/,/', str_replace(' tunisia', '', $normalized)) ?: [])));
            $rankedCandidates = array_merge(
                $segments,
                [$normalized],
                $tokens
            );

            foreach ($rankedCandidates as $rankedCandidate) {
                foreach (self::TUNISIA_FALLBACKS as $key => $fallback) {
                    if ('tunisia' === $key && $rankedCandidate !== $normalized) {
                        continue;
                    }

                    if ($rankedCandidate === $key || str_contains($rankedCandidate, $key) || str_contains($key, $rankedCandidate)) {
                        return $fallback;
                    }
                }
            }

            foreach (self::TUNISIA_FALLBACKS as $key => $fallback) {
                if ('tunisia' !== $key && ($normalized === $key || str_contains($normalized, $key) || str_contains($key, $normalized))) {
                    return $fallback;
                }
            }
        }

        return null;
    }

    private function normalizeKey(string $value): string
    {
        $value = mb_strtolower(trim($value));
        $value = str_replace(['-', '_', ',', '.', ';', ':', '/', '\\'], ' ', $value);
        $value = preg_replace('/\s+/', ' ', $value) ?? $value;

        return strtr($value, [
            'à' => 'a',
            'â' => 'a',
            'ä' => 'a',
            'ç' => 'c',
            'é' => 'e',
            'è' => 'e',
            'ê' => 'e',
            'ë' => 'e',
            'î' => 'i',
            'ï' => 'i',
            'ô' => 'o',
            'ö' => 'o',
            'ù' => 'u',
            'û' => 'u',
            'ü' => 'u',
            'î' => 'i',
            'ï' => 'i',
            'ô' => 'o',
            'œ' => 'oe',
        ]);
    }
}
