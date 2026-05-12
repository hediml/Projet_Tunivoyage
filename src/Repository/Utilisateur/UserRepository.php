<?php

namespace App\Repository\Utilisateur;

use App\Entity\Utilisateur\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<User>
 */
class UserRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    public function findOneByEmailAddress(string $email): ?User
    {
        return $this->createQueryBuilder('u')
            ->andWhere('LOWER(u.email) = :email')
            ->setParameter('email', strtolower(trim($email)))
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Returns all users except the one with the given ID.
     *
     * @return User[]
     */
    public function findAllExcept(int $excludeId): array
    {
        return $this->createQueryBuilder('u')
            ->andWhere('u.id != :excludeId')
            ->setParameter('excludeId', $excludeId)
            ->orderBy('u.username', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Returns users by an array of IDs.
     *
     * @param int[] $ids
     *
     * @return User[]
     */
    public function findByIds(array $ids): array
    {
        $ids = array_values(array_filter(array_map('intval', $ids), static fn (int $id): bool => $id > 0));
        if ($ids === []) {
            return [];
        }

        return $this->createQueryBuilder('u')
            ->andWhere('u.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return User[]
     */
    public function searchByQuery(string $query, int $excludeId, int $limit = 10): array
    {
        return $this->createQueryBuilder('u')
            ->andWhere('u.id != :excludeId')
            ->andWhere('u.username LIKE :query OR u.email LIKE :query')
            ->setParameter('excludeId', $excludeId)
            ->setParameter('query', '%' . $query . '%')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return array<int, array{label: string, total: int}>
     */
    public function countByRole(): array
    {
        return $this->createQueryBuilder('u')
            ->select('u.role AS label, COUNT(u.id) AS total')
            ->groupBy('u.role')
            ->getQuery()
            ->getArrayResult();
    }

    /**
     * @return array<int, array{label: string, total: int}>
     */
    public function countByVerificationStatus(): array
    {
        return $this->createQueryBuilder('u')
            ->select('CASE WHEN u.isVerified = 1 THEN \'Verified\' ELSE \'Pending\' END AS label, COUNT(u.id) AS total')
            ->groupBy('label')
            ->getQuery()
            ->getArrayResult();
    }

    /**
     * @return array<int, array{label: string, total: int}>
     */
    public function countByRegistrationMonth(): array
    {
        $conn = $this->getEntityManager()->getConnection();
        
        // Use SUBSTRING for better cross-database compatibility if DATE_FORMAT is not available
        $sql = "SELECT SUBSTRING(created_at, 1, 7) as label, COUNT(id_user) as total 
                FROM users 
                WHERE created_at IS NOT NULL 
                GROUP BY label 
                ORDER BY label ASC 
                LIMIT 12";
                
        return $conn->executeQuery($sql)->fetchAllAssociative();
    }
}
