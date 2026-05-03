<?php

namespace App\Controller\Forum;

use App\Service\Forum\ContentFilterService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/forum/content-filter')]
final class ContentFilterController
{
    public function __construct(
        private readonly ContentFilterService $contentFilterService,
    ) {
    }

    #[Route('/check', name: 'app_forum_content_filter_check', methods: ['POST'])]
    public function check(Request $request): JsonResponse
    {
        $content = (string) $request->request->get('content', '');
        $result = $this->contentFilterService->filterContent($content);

        return new JsonResponse($result);
    }
}
