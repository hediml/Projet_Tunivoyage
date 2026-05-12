<?php

namespace App\Repository\Messages;

use App\Entity\Messages\Message;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Message>
 */
class MessageRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Message::class);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findConversationSummaryRows(int $userId): array
    {
        if ($userId <= 0) {
            return [];
        }

        $sql = <<<'SQL'
SELECT
    u.id_user AS other_user_id,
    u.username AS other_user_name,
    lm.content AS last_message,
    lm.sender_id AS last_message_sender_id,
    lm.file_path AS last_message_file_path,
    lm.file_type AS last_message_file_type,
    lm.metadata AS last_message_metadata,
    lm.shared_post_id AS last_shared_post_id,
    lm.created_at AS last_created_at,
    COALESCE(uc.unread_count, 0) AS unread_count
FROM users u
JOIN (
    SELECT
        CASE WHEN sender_id = :userId THEN receiver_id ELSE sender_id END AS other_user_id,
        MAX(id_message) AS last_message_id
    FROM messages
    WHERE sender_id = :userId OR receiver_id = :userId
    GROUP BY CASE WHEN sender_id = :userId THEN receiver_id ELSE sender_id END
) conv ON conv.other_user_id = u.id_user
LEFT JOIN messages lm ON lm.id_message = conv.last_message_id
LEFT JOIN (
    SELECT sender_id AS other_user_id, COUNT(*) AS unread_count
    FROM messages
    WHERE receiver_id = :userId AND is_read = 0
    GROUP BY sender_id
) uc ON uc.other_user_id = u.id_user
ORDER BY lm.created_at DESC, lm.id_message DESC
SQL;

        return $this->connection()->fetchAllAssociative($sql, [
            'userId' => $userId,
        ], [
            'userId' => ParameterType::INTEGER,
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findConversationRows(int $currentUserId, int $otherUserId, int $lastId = 0): array
    {
        if ($currentUserId <= 0 || $otherUserId <= 0) {
            return [];
        }

        $afterClause = $lastId > 0 ? ' AND m.id_message > :lastId' : '';
        $sql = <<<SQL
SELECT
    m.id_message,
    m.sender_id,
    m.receiver_id,
    m.content,
    m.created_at,
    m.is_read,
    m.file_path,
    m.file_type,
    m.file_name,
    m.shared_post_id,
    s.username AS sender_name,
    r.username AS receiver_name,
    sp.content AS shared_post_content,
    sp.image_path AS shared_post_image_path,
    sp.created_at AS shared_post_created_at,
    su.username AS shared_post_username
FROM messages m
JOIN users s ON m.sender_id = s.id_user
JOIN users r ON m.receiver_id = r.id_user
LEFT JOIN posts sp ON m.shared_post_id = sp.post_id
LEFT JOIN users su ON sp.user_id = su.id_user
WHERE (
    (m.sender_id = :currentUserId AND m.receiver_id = :otherUserId)
    OR
    (m.sender_id = :otherUserId AND m.receiver_id = :currentUserId)
)
{$afterClause}
ORDER BY m.id_message ASC
SQL;

        $params = [
            'currentUserId' => $currentUserId,
            'otherUserId' => $otherUserId,
        ];
        $types = [
            'currentUserId' => ParameterType::INTEGER,
            'otherUserId' => ParameterType::INTEGER,
        ];

        if ($lastId > 0) {
            $params['lastId'] = $lastId;
            $types['lastId'] = ParameterType::INTEGER;
        }

        return $this->connection()->fetchAllAssociative($sql, $params, $types);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findAllForAdminRows(): array
    {
        $sql = <<<'SQL'
SELECT
    m.id_message,
    m.content,
    m.created_at,
    m.file_path,
    m.shared_post_id,
    s.username AS sender_name,
    r.username AS receiver_name,
    sp.content AS shared_post_content,
    su.username AS shared_post_username
FROM messages m
LEFT JOIN users s ON m.sender_id = s.id_user
LEFT JOIN users r ON m.receiver_id = r.id_user
LEFT JOIN posts sp ON m.shared_post_id = sp.post_id
LEFT JOIN users su ON sp.user_id = su.id_user
ORDER BY m.created_at DESC, m.id_message DESC
SQL;

        return $this->connection()->fetchAllAssociative($sql);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findAdminConversationSummaryRows(): array
    {
        $sql = <<<'SQL'
SELECT
    conv.user_a_id,
    conv.user_b_id,
    ua.username AS user_a_name,
    ub.username AS user_b_name,
    conv.total_messages,
    lm.content AS last_message,
    lm.file_path AS last_message_file_path,
    lm.shared_post_id AS last_shared_post_id,
    lm.created_at AS last_created_at
FROM (
    SELECT
        LEAST(sender_id, receiver_id) AS user_a_id,
        GREATEST(sender_id, receiver_id) AS user_b_id,
        MAX(id_message) AS last_message_id,
        COUNT(*) AS total_messages
    FROM messages
    GROUP BY LEAST(sender_id, receiver_id), GREATEST(sender_id, receiver_id)
) conv
JOIN messages lm ON lm.id_message = conv.last_message_id
JOIN users ua ON ua.id_user = conv.user_a_id
JOIN users ub ON ub.id_user = conv.user_b_id
ORDER BY lm.created_at DESC, lm.id_message DESC
SQL;

        return $this->connection()->fetchAllAssociative($sql);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findAdminConversationRows(int $userAId, int $userBId): array
    {
        if ($userAId <= 0 || $userBId <= 0 || $userAId === $userBId) {
            return [];
        }

        $sql = <<<'SQL'
SELECT
    m.id_message,
    m.sender_id,
    m.receiver_id,
    m.content,
    m.created_at,
    m.file_path,
    m.file_type,
    m.file_name,
    m.shared_post_id,
    s.username AS sender_name,
    r.username AS receiver_name,
    sp.content AS shared_post_content,
    sp.image_path AS shared_post_image_path,
    su.username AS shared_post_username
FROM messages m
JOIN users s ON m.sender_id = s.id_user
JOIN users r ON m.receiver_id = r.id_user
LEFT JOIN posts sp ON m.shared_post_id = sp.post_id
LEFT JOIN users su ON sp.user_id = su.id_user
WHERE
    (m.sender_id = :userAId AND m.receiver_id = :userBId)
    OR
    (m.sender_id = :userBId AND m.receiver_id = :userAId)
ORDER BY m.id_message ASC
SQL;

        return $this->connection()->fetchAllAssociative($sql, [
            'userAId' => $userAId,
            'userBId' => $userBId,
        ], [
            'userAId' => ParameterType::INTEGER,
            'userBId' => ParameterType::INTEGER,
        ]);
    }

    public function markConversationAsRead(int $currentUserId, int $otherUserId): void
    {
        if ($currentUserId <= 0 || $otherUserId <= 0) {
            return;
        }

        $this->connection()->executeStatement(
            'UPDATE messages SET is_read = 1 WHERE receiver_id = :currentUserId AND sender_id = :otherUserId AND is_read = 0',
            [
                'currentUserId' => $currentUserId,
                'otherUserId' => $otherUserId,
            ],
            [
                'currentUserId' => ParameterType::INTEGER,
                'otherUserId' => ParameterType::INTEGER,
            ]
        );
    }

    public function countUnreadForUser(int $userId): int
    {
        if ($userId <= 0) {
            return 0;
        }

        return (int) $this->connection()->fetchOne(
            'SELECT COUNT(*) FROM messages WHERE receiver_id = :userId AND is_read = 0',
            ['userId' => $userId],
            ['userId' => ParameterType::INTEGER]
        );
    }

    private function connection(): Connection
    {
        return $this->getEntityManager()->getConnection();
    }
}
