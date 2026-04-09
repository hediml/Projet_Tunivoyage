<?php

namespace App\Repository\Forum;

use App\Entity\Forum\Reaction;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Reaction>
 */
class ReactionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Reaction::class);
    }

    /**
     * @param int[] $targetIds
     *
     * @return array<int, array<string, int>>
     */
    public function fetchCounts(string $targetType, array $targetIds): array
    {
        $targetIds = array_values(array_filter(array_map('intval', $targetIds), static fn (int $id): bool => $id > 0));
        if ($targetIds === [] || !Reaction::isSupportedTarget($targetType)) {
            return [];
        }

        $rows = $this->createQueryBuilder('r')
            ->select('r.targetId AS targetId', 'r.reactionType AS reactionType', 'COUNT(r.id) AS total')
            ->andWhere('r.targetType = :targetType')
            ->andWhere('r.targetId IN (:targetIds)')
            ->setParameter('targetType', $targetType)
            ->setParameter('targetIds', $targetIds)
            ->groupBy('r.targetId, r.reactionType')
            ->getQuery()
            ->getArrayResult();

        $counts = [];
        foreach ($rows as $row) {
            $counts[(int) $row['targetId']][(string) $row['reactionType']] = (int) $row['total'];
        }

        return $counts;
    }

    /**
     * @param int[] $targetIds
     *
     * @return array<int, string>
     */
    public function fetchCurrentUserReactions(string $targetType, array $targetIds, int $userId): array
    {
        $targetIds = array_values(array_filter(array_map('intval', $targetIds), static fn (int $id): bool => $id > 0));
        if ($targetIds === [] || $userId <= 0 || !Reaction::isSupportedTarget($targetType)) {
            return [];
        }

        $rows = $this->createQueryBuilder('r')
            ->select('r.targetId AS targetId', 'r.reactionType AS reactionType')
            ->andWhere('r.targetType = :targetType')
            ->andWhere('r.targetId IN (:targetIds)')
            ->andWhere('IDENTITY(r.user) = :userId')
            ->setParameter('targetType', $targetType)
            ->setParameter('targetIds', $targetIds)
            ->setParameter('userId', $userId)
            ->getQuery()
            ->getArrayResult();

        $current = [];
        foreach ($rows as $row) {
            $current[(int) $row['targetId']] = (string) $row['reactionType'];
        }

        return $current;
    }

    /**
     * @param int[] $targetIds
     *
     * @return array<int, array<int, array{user_id: int, username: string, photo_path: string, reaction_type: string}>>
     */
    public function fetchReactors(string $targetType, array $targetIds, int $limitPerTarget = 8): array
    {
        $targetIds = array_values(array_filter(array_map('intval', $targetIds), static fn (int $id): bool => $id > 0));
        $limitPerTarget = max(1, $limitPerTarget);
        if ($targetIds === [] || !Reaction::isSupportedTarget($targetType)) {
            return [];
        }

        $rows = $this->createQueryBuilder('r')
            ->select(
                'r.targetId AS targetId',
                'r.reactionType AS reactionType',
                'IDENTITY(r.user) AS userId',
                'u.username AS username',
                'u.photoProfil AS photoProfil'
            )
            ->leftJoin('r.user', 'u')
            ->andWhere('r.targetType = :targetType')
            ->andWhere('r.targetId IN (:targetIds)')
            ->setParameter('targetType', $targetType)
            ->setParameter('targetIds', $targetIds)
            ->orderBy('r.targetId', 'ASC')
            ->addOrderBy('r.createdAt', 'DESC')
            ->addOrderBy('r.id', 'DESC')
            ->getQuery()
            ->getArrayResult();

        $reactors = [];
        $perTargetCount = [];

        foreach ($rows as $row) {
            $targetId = (int) ($row['targetId'] ?? 0);
            if ($targetId <= 0) {
                continue;
            }

            $perTargetCount[$targetId] = (int) ($perTargetCount[$targetId] ?? 0);
            if ($perTargetCount[$targetId] >= $limitPerTarget) {
                continue;
            }

            $reactors[$targetId][] = [
                'user_id' => (int) ($row['userId'] ?? 0),
                'username' => trim((string) ($row['username'] ?? 'Utilisateur')) ?: 'Utilisateur',
                'photo_path' => trim((string) ($row['photoProfil'] ?? '')),
                'reaction_type' => (string) ($row['reactionType'] ?? Reaction::REACTION_LIKE),
            ];
            ++$perTargetCount[$targetId];
        }

        return $reactors;
    }

    /**
     * @param int[] $targetIds
     */
    public function deleteByTargets(string $targetType, array $targetIds): void
    {
        $targetIds = array_values(array_filter(array_map('intval', $targetIds), static fn (int $id): bool => $id > 0));
        if ($targetIds === [] || !Reaction::isSupportedTarget($targetType)) {
            return;
        }

        $this->createQueryBuilder('r')
            ->delete()
            ->where('r.targetType = :targetType')
            ->andWhere('r.targetId IN (:targetIds)')
            ->setParameter('targetType', $targetType)
            ->setParameter('targetIds', $targetIds)
            ->getQuery()
            ->execute();
    }
}
