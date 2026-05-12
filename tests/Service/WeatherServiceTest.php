<?php

namespace App\Tests\Service;

use App\Service\WeatherService;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class WeatherServiceTest extends TestCase
{
    public function testCurrentWeatherIsMappedFromApiResponse(): void
    {
        $response = new MockResponse(json_encode([
            'current' => [
                'temperature_2m' => 26.5,
                'relative_humidity_2m' => 62,
                'wind_speed_10m' => 18.2,
                'weather_code' => 3,
            ],
            'daily' => [
                'temperature_2m_max' => [30.0],
                'temperature_2m_min' => [21.0],
                'sunrise' => ['2026-04-25T05:44'],
                'sunset' => ['2026-04-25T18:59'],
            ],
        ], JSON_THROW_ON_ERROR));

        $service = new WeatherService(new MockHttpClient($response));
        $weather = $service->getCurrentWeather(36.8, 10.18);

        self::assertNotNull($weather);
        self::assertSame(26.5, $weather['temperature']);
        self::assertSame(62, $weather['humidity']);
        self::assertSame(18.2, $weather['wind']);
        self::assertSame('Nuageux', $weather['description']);
        self::assertEquals(30.0, $weather['max']);
        self::assertEquals(21.0, $weather['min']);
    }
}
