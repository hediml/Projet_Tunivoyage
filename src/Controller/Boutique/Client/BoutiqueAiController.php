<?php

declare(strict_types=1);

namespace App\Controller\Boutique\Client;

use App\Service\Boutique\AiProductFilter;
use App\Service\Boutique\SimpleProductIntentFilter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/boutique/ai')]
final class BoutiqueAiController extends AbstractController
{
    #[Route('/filter', name: 'app_boutique_ai_filter', methods: ['POST'])]
    public function filter(
        Request $request,
        AiProductFilter $aiFilter,
        SimpleProductIntentFilter $fallbackFilter,
    ): JsonResponse
    {
        $payload = [];
        $contentType = (string) $request->headers->get('Content-Type', '');
        if (str_contains($contentType, 'application/json')) {
            $payload = json_decode((string) $request->getContent(), true) ?: [];
        } else {
            $payload = $request->request->all();
        }

        $query = trim((string) ($payload['q'] ?? $payload['query'] ?? ''));
        if ($query === '') {
            return $this->json(['ok' => false, 'error' => 'Requête vide.'], 400);
        }

        try {
            $result = $aiFilter->filterProductIds($query);
            $ids = $result['ids'];
            $mode = 'ollama';
            $model = $result['model'] ?? '';
            if (!is_array($ids) || $ids === []) {
                // Ollama sometimes returns empty/invalid selections; fallback to deterministic filter.
                $ids = $fallbackFilter->filterIds($query);
                $mode = 'simple';
                $model = '';
            }
        } catch (\Throwable) {
            $ids = $fallbackFilter->filterIds($query);
            $mode = 'simple';
            $model = '';
        }

        return $this->json([
            'ok' => true,
            'ids' => $ids,
            'mode' => $mode,
            'model' => $model,
        ]);
    }
}
