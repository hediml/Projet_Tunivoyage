<?php

namespace App\Service;

use Symfony\Contracts\HttpClient\HttpClientInterface;

class WeatherService
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
    ) {
    }

    public function getCurrentWeather(float $latitude, float $longitude): ?array
    {
        try {
            $response = $this->httpClient->request('GET', 'https://api.open-meteo.com/v1/forecast', [
                'query' => [
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'current' => 'temperature_2m,relative_humidity_2m,wind_speed_10m,weather_code',
                    'daily' => 'temperature_2m_max,temperature_2m_min,sunrise,sunset',
                    'timezone' => 'auto',
                    'forecast_days' => 1,
                ],
                'timeout' => 15,
            ]);

            if (200 !== $response->getStatusCode()) {
                return null;
            }

            $data = $response->toArray(false);
        } catch (\Throwable) {
            return null;
        }

        if (!isset($data['current'])) {
            return null;
        }

        return [
            'temperature' => $data['current']['temperature_2m'] ?? null,
            'humidity' => $data['current']['relative_humidity_2m'] ?? null,
            'wind' => $data['current']['wind_speed_10m'] ?? null,
            'weather_code' => $data['current']['weather_code'] ?? null,
            'description' => $this->describeWeatherCode((int) ($data['current']['weather_code'] ?? -1)),
            'max' => $data['daily']['temperature_2m_max'][0] ?? null,
            'min' => $data['daily']['temperature_2m_min'][0] ?? null,
            'sunrise' => $data['daily']['sunrise'][0] ?? null,
            'sunset' => $data['daily']['sunset'][0] ?? null,
        ];
    }

    private function describeWeatherCode(int $code): string
    {
        return match (true) {
            0 === $code => 'Ciel degage',
            in_array($code, [1, 2], true) => 'Partiellement nuageux',
            3 === $code => 'Nuageux',
            in_array($code, [45, 48], true) => 'Brouillard',
            in_array($code, [51, 53, 55, 56, 57], true) => 'Bruine',
            in_array($code, [61, 63, 65, 66, 67], true) => 'Pluie',
            in_array($code, [71, 73, 75, 77], true) => 'Neige',
            in_array($code, [80, 81, 82], true) => 'Averses',
            in_array($code, [95, 96, 99], true) => 'Orage',
            default => 'Conditions variables',
        };
    }
}
