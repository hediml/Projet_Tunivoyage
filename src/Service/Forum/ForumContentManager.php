<?php

namespace App\Service\Forum;

final class ForumContentManager
{
    private ContentFilterService $contentFilterService;

    public function __construct(?ContentFilterService $contentFilterService = null)
    {
        $this->contentFilterService = $contentFilterService ?? new ContentFilterService();
    }
}
