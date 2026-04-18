<?php

namespace App\Controller\Forum\Legacy;

use App\Model\Forum\Like;
use PDO;

class LikeController
{
    private Like $like;

    public function __construct(PDO $db)
    {
        $this->like = new Like($db);
    }

    public function togglePost(int $postId, int $userId): bool|string
    {
        return $this->like->togglePostLike($postId, $userId);
    }

    public function toggleComment(int $commentId, int $userId): bool|string
    {
        return $this->like->toggleCommentLike($commentId, $userId);
    }

    public function reactToPost(int $postId, int $userId, string $reactionType): bool|string
    {
        return $this->like->setPostReaction($postId, $userId, $reactionType);
    }

    public function reactToComment(int $commentId, int $userId, string $reactionType): bool|string
    {
        return $this->like->setCommentReaction($commentId, $userId, $reactionType);
    }

    public function reactToMessage(int $messageId, int $userId, string $reactionType): bool|string
    {
        return $this->like->setMessageReaction($messageId, $userId, $reactionType);
    }
}
