<?php

declare(strict_types=1);

namespace App\Service\AI;

use App\Entity\Boutique\Materiel;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class PythonBoutiqueFilterClient
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly string $baseUrl = 'http://127.0.0.1:8001',
    ) {}

    /**
     * @param Materiel[] $products
     * @return int[] ids
     */
    public function filterIds(string $intent, array $products, int $limit = 24): array
    {
        $intent = trim($intent);
        if ($intent === '') {
            return [];
        }

        $dataset = [];
        foreach ($products as $product) {
            if (!$product instanceof Materiel) {
                continue;
            }
            $dataset[] = [
                'id' => (int) $product->getId(),
                'nom' => (string) ($product->getNom() ?? ''),
                'categorie' => $product->getCategorie() ? (string) ($product->getCategorie()->getService() ?? '') : '',
                'description' => (string) ($product->getDescription() ?? ''),
            ];
        }

        try {
            $response = $this->httpClient->request('POST', rtrim($this->baseUrl, '/') . '/boutique/filter', [
                'json' => [
                    'intention' => $intent,
                    'produits' => $dataset,
                    'limit' => max(1, min(200, $limit)),
                ],
                'timeout' => 15,
            ]);
            $data = $response->toArray(false);
        } catch (TransportExceptionInterface $e) {
            throw new \RuntimeException('Python AI service unreachable: ' . $e->getMessage(), 0, $e);
        }

        $ids = $data['ids'] ?? [];
        if (!is_array($ids)) {
            return [];
        }

        $out = [];
        foreach ($ids as $id) {
            $id = (int) $id;
            if ($id > 0) {
                $out[] = $id;
            }
        }

        return array_values(array_unique($out));
    }
}

