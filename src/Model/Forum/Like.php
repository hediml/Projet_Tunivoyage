<?php

namespace App\Model\Forum;

use PDO;
use PDOException;

class Like
{
    public const REACTION_LIKE = 'like';
    public const REACTION_HAHA = 'haha';
    public const REACTION_GRR = 'grr';

    private PDO $conn;
    private string $tableName = 'likes';

    public function __construct(PDO $db)
    {
        $this->conn = $db;
        $this->ensureSchema();
    }

    public static function getReactionDefinitions(): array
    {
        return [
            self::REACTION_LIKE => ['label' => 'Like', 'emoji' => '👍'],
            self::REACTION_HAHA => ['label' => 'Haha', 'emoji' => '😂'],
            self::REACTION_GRR => ['label' => 'Grr', 'emoji' => '😤'],
        ];
    }

    public function attachPostStats(array $posts, int $userId = 0): array
    {
        return $this->attachStats($posts, 'post_id', 'post_id', $userId);
    }

    public function attachCommentStats(array $comments, int $userId = 0): array
    {
        return $this->attachStats($comments, 'id_comments', 'comment_id', $userId);
    }

    public function attachMessageStats(array $messages, int $userId = 0): array
    {
        return $this->attachStats($messages, 'id_message', 'message_id', $userId);
    }

    public function togglePostLike(int $postId, int $userId): bool|string
    {
        return $this->setPostReaction($postId, $userId, self::REACTION_LIKE);
    }

    public function toggleCommentLike(int $commentId, int $userId): bool|string
    {
        return $this->setCommentReaction($commentId, $userId, self::REACTION_LIKE);
    }

    public function setPostReaction(int $postId, int $userId, string $reactionType): bool|string
    {
        if ($postId <= 0 || $userId <= 0) {
            return "Reaction de publication invalide.";
        }

        if (!$this->postExists($postId)) {
            return "Publication introuvable.";
        }

        return $this->setReaction('post_id', $postId, $userId, $reactionType);
    }

    public function setCommentReaction(int $commentId, int $userId, string $reactionType): bool|string
    {
        if ($commentId <= 0 || $userId <= 0) {
            return "Reaction de commentaire invalide.";
        }

        if (!$this->commentExists($commentId)) {
            return "Commentaire introuvable.";
        }

        return $this->setReaction('comment_id', $commentId, $userId, $reactionType);
    }

    public function setMessageReaction(int $messageId, int $userId, string $reactionType): bool|string
    {
        if ($messageId <= 0 || $userId <= 0) {
            return "Reaction de message invalide.";
        }

        if (!$this->messageExists($messageId)) {
            return "Message introuvable.";
        }

        return $this->setReaction('message_id', $messageId, $userId, $reactionType);
    }

    public function deleteByPostId(int $postId): void
    {
        $this->deleteByTarget('post_id', [$postId]);
    }

    public function deleteByCommentId(int $commentId): void
    {
        $this->deleteByTarget('comment_id', [$commentId]);
    }

    public function deleteByCommentIds(array $commentIds): void
    {
        $this->deleteByTarget('comment_id', $commentIds);
    }

    public function deleteByMessageId(int $messageId): void
    {
        $this->deleteByTarget('message_id', [$messageId]);
    }

    public function deleteForUser(int $userId): void
    {
        if ($userId <= 0) {
            return;
        }

        $deleteOwnReactions = $this->conn->prepare("DELETE FROM {$this->tableName} WHERE user_id = ?");
        $deleteOwnReactions->bindValue(1, $userId, PDO::PARAM_INT);
        $deleteOwnReactions->execute();

        $deleteOnOwnPosts = $this->conn->prepare(
            "DELETE FROM {$this->tableName}
             WHERE post_id IN (
                SELECT post_id FROM (
                    SELECT post_id FROM posts WHERE user_id = ?
                ) AS owned_posts
             )"
        );
        $deleteOnOwnPosts->bindValue(1, $userId, PDO::PARAM_INT);
        $deleteOnOwnPosts->execute();

        $deleteOnOwnComments = $this->conn->prepare(
            "DELETE FROM {$this->tableName}
             WHERE comment_id IN (
                SELECT id_comments FROM (
                    SELECT id_comments FROM comments WHERE user_id = ?
                ) AS owned_comments
             )"
        );
        $deleteOnOwnComments->bindValue(1, $userId, PDO::PARAM_INT);
        $deleteOnOwnComments->execute();

        $deleteOnCommentsUnderOwnPosts = $this->conn->prepare(
            "DELETE FROM {$this->tableName}
             WHERE comment_id IN (
                SELECT id_comments FROM (
                    SELECT c.id_comments
                    FROM comments c
                    INNER JOIN posts p ON p.post_id = c.post_id
                    WHERE p.user_id = ?
                ) AS own_post_comments
             )"
        );
        $deleteOnCommentsUnderOwnPosts->bindValue(1, $userId, PDO::PARAM_INT);
        $deleteOnCommentsUnderOwnPosts->execute();

        $deleteOnOwnMessages = $this->conn->prepare(
            "DELETE FROM {$this->tableName}
             WHERE message_id IN (
                SELECT id_message FROM (
                    SELECT id_message FROM messages WHERE sender_id = ? OR receiver_id = ?
                ) AS owned_messages
             )"
        );
        $deleteOnOwnMessages->bindValue(1, $userId, PDO::PARAM_INT);
        $deleteOnOwnMessages->bindValue(2, $userId, PDO::PARAM_INT);
        $deleteOnOwnMessages->execute();
    }

    private function attachStats(array $rows, string $rowIdField, string $column, int $userId = 0): array
    {
        $targetIds = array_values(array_unique(array_filter(array_map(
            static fn (array $row): int => (int) ($row[$rowIdField] ?? 0),
            $rows
        ))));

        if ($targetIds === []) {
            return $rows;
        }

        $reactionCounts = $this->fetchReactionCounts($column, $targetIds);
        $currentReactions = $userId > 0 ? $this->fetchCurrentReactions($column, $targetIds, $userId) : [];
        $definitions = self::getReactionDefinitions();

        foreach ($rows as &$row) {
            $targetId = (int) ($row[$rowIdField] ?? 0);
            $counts = array_fill_keys(array_keys($definitions), 0);
            $total = 0;

            if (isset($reactionCounts[$targetId])) {
                foreach ($reactionCounts[$targetId] as $reactionType => $count) {
                    $counts[$reactionType] = $count;
                    $total += $count;
                }
            }

            $currentReaction = $currentReactions[$targetId] ?? null;
            $row['reaction_counts'] = $counts;
            $row['current_reaction'] = $currentReaction;
            $row['reactions_total'] = $total;

            // Backward-compatible fields for older templates or stats.
            $row['likes_count'] = $total;
            $row['is_liked'] = null !== $currentReaction;
        }
        unset($row);

        return $rows;
    }

    private function setReaction(string $column, int $targetId, int $userId, string $reactionType): bool|string
    {
        if (!in_array($column, ['post_id', 'comment_id', 'message_id'], true)) {
            return "Type de reaction invalide.";
        }

        if (!array_key_exists($reactionType, self::getReactionDefinitions())) {
            return "Reaction invalide.";
        }

        try {
            $currentReaction = $this->getCurrentReaction($column, $targetId, $userId);

            if ($currentReaction === $reactionType) {
                $delete = $this->conn->prepare("DELETE FROM {$this->tableName} WHERE user_id = ? AND {$column} = ?");
                $delete->bindValue(1, $userId, PDO::PARAM_INT);
                $delete->bindValue(2, $targetId, PDO::PARAM_INT);
                $delete->execute();
                return true;
            }

            if (null !== $currentReaction) {
                $update = $this->conn->prepare("UPDATE {$this->tableName} SET reaction_type = ?, created_at = NOW() WHERE user_id = ? AND {$column} = ?");
                $update->bindValue(1, $reactionType);
                $update->bindValue(2, $userId, PDO::PARAM_INT);
                $update->bindValue(3, $targetId, PDO::PARAM_INT);
                $update->execute();
                return true;
            }

            $insert = $this->conn->prepare(
                "INSERT INTO {$this->tableName} (user_id, {$column}, reaction_type, created_at) VALUES (?, ?, ?, NOW())"
            );
            $insert->bindValue(1, $userId, PDO::PARAM_INT);
            $insert->bindValue(2, $targetId, PDO::PARAM_INT);
            $insert->bindValue(3, $reactionType);
            $insert->execute();

            return true;
        } catch (PDOException $exception) {
            return "Impossible de mettre a jour la reaction.";
        }
    }

    private function deleteByTarget(string $column, array $targetIds): void
    {
        if (!in_array($column, ['post_id', 'comment_id', 'message_id'], true)) {
            return;
        }

        $targetIds = array_values(array_filter(array_map('intval', $targetIds), static fn (int $id): bool => $id > 0));
        if ($targetIds === []) {
            return;
        }

        $placeholders = implode(', ', array_fill(0, count($targetIds), '?'));
        $stmt = $this->conn->prepare("DELETE FROM {$this->tableName} WHERE {$column} IN ({$placeholders})");
        foreach ($targetIds as $index => $targetId) {
            $stmt->bindValue($index + 1, $targetId, PDO::PARAM_INT);
        }
        $stmt->execute();
    }

    private function fetchReactionCounts(string $column, array $targetIds): array
    {
        if (!in_array($column, ['post_id', 'comment_id', 'message_id'], true) || $targetIds === []) {
            return [];
        }

        $placeholders = implode(', ', array_fill(0, count($targetIds), '?'));
        $stmt = $this->conn->prepare(
            "SELECT {$column} AS target_id, reaction_type, COUNT(*) AS reactions_count
             FROM {$this->tableName}
             WHERE {$column} IN ({$placeholders})
             GROUP BY {$column}, reaction_type"
        );

        foreach ($targetIds as $index => $targetId) {
            $stmt->bindValue($index + 1, $targetId, PDO::PARAM_INT);
        }

        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $grouped = [];
        foreach ($rows as $row) {
            $targetId = (int) ($row['target_id'] ?? 0);
            $reactionType = (string) ($row['reaction_type'] ?? self::REACTION_LIKE);
            $grouped[$targetId][$reactionType] = (int) ($row['reactions_count'] ?? 0);
        }

        return $grouped;
    }

    private function fetchCurrentReactions(string $column, array $targetIds, int $userId): array
    {
        if (!in_array($column, ['post_id', 'comment_id', 'message_id'], true) || $targetIds === [] || $userId <= 0) {
            return [];
        }

        $placeholders = implode(', ', array_fill(0, count($targetIds), '?'));
        $stmt = $this->conn->prepare(
            "SELECT {$column} AS target_id, reaction_type
             FROM {$this->tableName}
             WHERE user_id = ? AND {$column} IN ({$placeholders})"
        );

        $stmt->bindValue(1, $userId, PDO::PARAM_INT);
        foreach ($targetIds as $index => $targetId) {
            $stmt->bindValue($index + 2, $targetId, PDO::PARAM_INT);
        }

        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $current = [];
        foreach ($rows as $row) {
            $current[(int) ($row['target_id'] ?? 0)] = (string) ($row['reaction_type'] ?? self::REACTION_LIKE);
        }

        return $current;
    }

    private function getCurrentReaction(string $column, int $targetId, int $userId): ?string
    {
        $stmt = $this->conn->prepare("SELECT reaction_type FROM {$this->tableName} WHERE user_id = ? AND {$column} = ? LIMIT 1");
        $stmt->bindValue(1, $userId, PDO::PARAM_INT);
        $stmt->bindValue(2, $targetId, PDO::PARAM_INT);
        $stmt->execute();
        $value = $stmt->fetchColumn();

        return false === $value ? null : (string) $value;
    }

    private function postExists(int $postId): bool
    {
        $stmt = $this->conn->prepare("SELECT 1 FROM posts WHERE post_id = ? LIMIT 1");
        $stmt->bindValue(1, $postId, PDO::PARAM_INT);
        $stmt->execute();

        return (bool) $stmt->fetchColumn();
    }

    private function commentExists(int $commentId): bool
    {
        $stmt = $this->conn->prepare("SELECT 1 FROM comments WHERE id_comments = ? LIMIT 1");
        $stmt->bindValue(1, $commentId, PDO::PARAM_INT);
        $stmt->execute();

        return (bool) $stmt->fetchColumn();
    }

    private function messageExists(int $messageId): bool
    {
        $stmt = $this->conn->prepare("SELECT 1 FROM messages WHERE id_message = ? LIMIT 1");
        $stmt->bindValue(1, $messageId, PDO::PARAM_INT);
        $stmt->execute();

        return (bool) $stmt->fetchColumn();
    }

    private function ensureSchema(): void
    {
        $this->conn->exec(
            "CREATE TABLE IF NOT EXISTS {$this->tableName} (
                id_like INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                post_id INT NULL,
                comment_id INT NULL,
                message_id INT NULL,
                reaction_type VARCHAR(20) NOT NULL DEFAULT 'like',
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_likes_user (user_id),
                INDEX idx_likes_post (post_id),
                INDEX idx_likes_comment (comment_id),
                INDEX idx_likes_message (message_id),
                UNIQUE KEY uniq_user_post (user_id, post_id),
                UNIQUE KEY uniq_user_comment (user_id, comment_id),
                UNIQUE KEY uniq_user_message (user_id, message_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        $this->ensureColumnExists('post_id', 'INT NULL AFTER user_id');
        $this->ensureColumnExists('comment_id', 'INT NULL AFTER post_id');
        $this->ensureColumnExists('message_id', 'INT NULL AFTER comment_id');
        $this->ensureColumnExists('reaction_type', "VARCHAR(20) NOT NULL DEFAULT 'like' AFTER message_id");
        $this->ensureColumnExists('created_at', 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER reaction_type');
        $this->ensureNullableColumn('post_id', 'INT(11) NULL');
        $this->ensureNullableColumn('comment_id', 'INT(11) NULL');
        $this->ensureNullableColumn('message_id', 'INT(11) NULL');
        $this->ensureIndexExists('idx_likes_user', 'INDEX `idx_likes_user` (`user_id`)');
        $this->ensureIndexExists('idx_likes_post', 'INDEX `idx_likes_post` (`post_id`)');
        $this->ensureIndexExists('idx_likes_comment', 'INDEX `idx_likes_comment` (`comment_id`)');
        $this->ensureIndexExists('idx_likes_message', 'INDEX `idx_likes_message` (`message_id`)');
        $this->ensureIndexExists('uniq_user_post', 'UNIQUE INDEX `uniq_user_post` (`user_id`, `post_id`)');
        $this->ensureIndexExists('uniq_user_comment', 'UNIQUE INDEX `uniq_user_comment` (`user_id`, `comment_id`)');
        $this->ensureIndexExists('uniq_user_message', 'UNIQUE INDEX `uniq_user_message` (`user_id`, `message_id`)');

        $this->conn->exec(
            "UPDATE {$this->tableName}
             SET reaction_type = 'like'
             WHERE reaction_type IS NULL OR TRIM(reaction_type) = ''"
        );
    }

    private function ensureColumnExists(string $column, string $definition): void
    {
        $stmt = $this->conn->prepare(
            "SELECT 1
             FROM information_schema.columns
             WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?
             LIMIT 1"
        );
        $stmt->bindValue(1, $this->tableName);
        $stmt->bindValue(2, $column);
        $stmt->execute();

        if (!$stmt->fetchColumn()) {
            $this->conn->exec("ALTER TABLE {$this->tableName} ADD COLUMN {$column} {$definition}");
        }
    }

    private function ensureNullableColumn(string $column, string $definition): void
    {
        $stmt = $this->conn->prepare(
            "SELECT IS_NULLABLE
             FROM information_schema.columns
             WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?
             LIMIT 1"
        );
        $stmt->bindValue(1, $this->tableName);
        $stmt->bindValue(2, $column);
        $stmt->execute();
        $nullable = $stmt->fetchColumn();

        if ($nullable === false || strtoupper((string) $nullable) === 'YES') {
            return;
        }

        $this->conn->exec("ALTER TABLE {$this->tableName} MODIFY {$column} {$definition}");
    }

    private function ensureIndexExists(string $indexName, string $definition): void
    {
        $stmt = $this->conn->prepare(
            "SELECT 1
             FROM information_schema.statistics
             WHERE table_schema = DATABASE() AND table_name = ? AND index_name = ?
             LIMIT 1"
        );
        $stmt->bindValue(1, $this->tableName);
        $stmt->bindValue(2, $indexName);
        $stmt->execute();

        if ($stmt->fetchColumn()) {
            return;
        }

        try {
            $this->conn->exec("ALTER TABLE {$this->tableName} ADD {$definition}");
        } catch (PDOException $exception) {
            // Ignore duplicate/legacy index issues so the social layer stays usable.
        }
    }
}
