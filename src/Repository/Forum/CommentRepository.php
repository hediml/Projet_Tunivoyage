<?php

namespace App\Repository\Forum;

use App\Entity\Forum\Comment;
use App\Entity\Forum\Post;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Comment>
 */
class CommentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Comment::class);
    }

    /**
     * @param int[] $postIds
     *
     * @return Comment[]
     */
    public function findByPostIds(array $postIds): array
    {
        $postIds = array_values(array_filter(array_map('intval', $postIds), static fn (int $id): bool => $id > 0));
        if ($postIds === []) {
            return [];
        }

        return $this->createQueryBuilder('c')
            ->leftJoin('c.user', 'u')
            ->addSelect('u')
            ->leftJoin('c.post', 'p')
            ->addSelect('p')
            ->leftJoin('c.parentComment', 'pc')
            ->addSelect('pc')
            ->andWhere('p.id IN (:postIds)')
            ->setParameter('postIds', $postIds)
            ->orderBy('c.createdAt', 'ASC')
            ->addOrderBy('c.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return Comment[]
     */
    public function findByPostOrdered(Post $post): array
    {
        return $this->findByPostIds([(int) $post->getId()]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findAllForAdminRows(): array
    {
        return $this->createQueryBuilder('c')
            ->select(
                'c.id AS id',
                'c.content AS content',
                'c.createdAt AS createdAt',
                'IDENTITY(c.post) AS postId',
                'IDENTITY(c.user) AS userId',
                'u.username AS username',
                'p.content AS postContent'
            )
            ->leftJoin('c.user', 'u')
            ->leftJoin('c.post', 'p')
            ->orderBy('c.createdAt', 'DESC')
            ->addOrderBy('c.id', 'DESC')
            ->getQuery()
            ->getArrayResult();
    }

    public function reparentChildren(Comment $comment): void
    {
        $this->createQueryBuilder('c')
            ->update()
            ->set('c.parentComment', 'NULL')
            ->where('c.parentComment = :comment')
            ->setParameter('comment', $comment)
            ->getQuery()
            ->execute();
    }

    /**
     * Retourne l identifiant du commentaire racine et tous ses descendants.
     *
     * @return int[]
     */
    public function findThreadIds(Comment $rootComment): array
    {
        $rootId = (int) $rootComment->getId();
        if ($rootId <= 0) {
            return [];
        }

        $postId = (int) $rootComment->getPost()?->getId();
        if ($postId <= 0) {
            return [$rootId];
        }

        $rows = $this->createQueryBuilder('c')
            ->select('c.id AS id', 'IDENTITY(c.parentComment) AS parentId')
            ->andWhere('IDENTITY(c.post) = :postId')
            ->setParameter('postId', $postId)
            ->getQuery()
            ->getArrayResult();

        $childrenByParent = [];
        foreach ($rows as $row) {
            $commentId = (int) ($row['id'] ?? 0);
            $parentId = (int) ($row['parentId'] ?? 0);
            if ($commentId <= 0 || $parentId <= 0) {
                continue;
            }

            $childrenByParent[$parentId][] = $commentId;
        }

        $toVisit = [$rootId];
        $thread = [];

        while ($toVisit !== []) {
            $currentId = (int) array_pop($toVisit);
            if ($currentId <= 0 || isset($thread[$currentId])) {
                continue;
            }

            $thread[$currentId] = true;
            foreach ($childrenByParent[$currentId] ?? [] as $childId) {
                if (!isset($thread[$childId])) {
                    $toVisit[] = (int) $childId;
                }
            }
        }

        return array_keys($thread);
    }
}
