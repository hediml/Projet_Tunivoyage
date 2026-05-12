<?php

namespace App\Tests\Service;

use App\Service\LocationLookupService;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class LocationLookupServiceTest extends TestCase
{
    public function testSearchReturnsEmptyArrayForBlankQuery(): void
    {
        $service = new LocationLookupService(new MockHttpClient());

        self::assertSame([], $service->search('   '));
    }

    public function testGeocodeDestinationUsesLocalFallbackWhenRemoteLookupFails(): void
    {
        $client = new MockHttpClient([
            new MockResponse('[]'),
            new MockResponse('[]'),
            new MockResponse('[]'),
            new MockResponse('[]'),
            new MockResponse('[]'),
        ]);

        $service = new LocationLookupService($client);
        $location = $service->geocodeDestination('', 'Ain Draham', 'Nord-Ouest');

        self::assertNotNull($location);
        self::assertSame('Ain Draham, Tunisia', $location['label']);
        self::assertSame(36.7778, $location['latitude']);
        self::assertSame(8.6833, $location['longitude']);
    }
}

