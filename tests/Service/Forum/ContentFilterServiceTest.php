<?php

namespace App\Tests\Service\Forum;

use App\Repository\Forum\BadWordRepository;
use App\Service\Forum\ContentFilterService;
use App\Service\Forum\MlContentModerationService;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

class ContentFilterServiceTest extends TestCase
{
    public function testCleanContentWithRepositoryWords(): void
    {
        $repository = $this->createBadWordRepository([
            ['word' => 'interdit', 'action' => 'block'],
            ['word' => 'secret', 'action' => 'replace'],
        ]);

        $service = new ContentFilterService($repository);
        $result = $service->filterContent('Bonjour tout le monde');

        $this->assertTrue($result['isClean']);
        $this->assertSame([], $result['violations']);
        $this->assertSame('Bonjour tout le monde', $result['filteredContent']);
        $this->assertNull($result['action']);
    }

    public function testReplaceWordFromRepository(): void
    {
        $repository = $this->createBadWordRepository([
            ['word' => 'secret', 'action' => 'replace'],
        ]);

        $service = new ContentFilterService($repository);
        $result = $service->filterContent('Ce message contient un secret');

        $this->assertTrue($result['isClean']);
        $this->assertSame('replace', $result['action']);
        $this->assertSame(['secret'], $result['violations']);
        $this->assertSame('Ce message contient un ******', $result['filteredContent']);
    }

    public function testBlockWordFromRepository(): void
    {
        $repository = $this->createBadWordRepository([
            ['word' => 'interdit', 'action' => 'block'],
        ]);

        $service = new ContentFilterService($repository);
        $result = $service->filterContent('Ce message est interdit');

        $this->assertFalse($result['isClean']);
        $this->assertSame('block', $result['action']);
        $this->assertSame(['interdit'], $result['violations']);
        $this->assertSame('Ce message est interdit', $result['filteredContent']);
    }

    public function testLocalMlModelCanBlockContent(): void
    {
        $repository = $this->createBadWordRepository([]);
        $client = new MockHttpClient(new MockResponse(json_encode([
            'label' => 'toxic',
            'score' => 0.94,
            'action' => 'block',
            'detected_words' => [
                ['word' => 'agressive', 'action' => 'block']
            ]
        ])));

        $mlService = new MlContentModerationService(
            httpClient: $client,
            localApiUrl: 'http://ml.test',
            enabled: true,
        );

        $service = new ContentFilterService($repository, $mlService);
        $result = $service->filterContent('Phrase agressive sans badword exact');

        $this->assertFalse($result['isClean']);
        $this->assertSame('block', $result['action']);
        $this->assertSame(['agressive'], $result['violations']);
        $this->assertSame('toxic', $result['ml']['label']);
        $this->assertSame(0.94, $result['ml']['score']);
    }

    /**
     * @param array<int, array{word: string, action: string}> $words
     */
    private function createBadWordRepository(array $words): BadWordRepository
    {
        $repository = $this->createMock(BadWordRepository::class);
        $repository->method('findActiveWords')->willReturn($words);

        return $repository;
    }
}
