<?php

namespace App\Repository\Reclamation;

use App\Entity\Reclamation\Reclamation;
use App\Entity\Utilisateur\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Reclamation>
 */
class ReclamationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Reclamation::class);
    }

    /**
     * @return Reclamation[]
     */
    public function findForAdmin(?string $status = null, ?string $type = null): array
    {
        $qb = $this->createQueryBuilder('r')
            ->leftJoin('r.user', 'u')
            ->addSelect('u')
            ->orderBy('r.dateEnvoi', 'DESC');

        if ($status) {
            $qb->andWhere('r.statut = :status')->setParameter('status', trim($status));
        }

        if ($type) {
            $qb->andWhere('r.type = :type')->setParameter('type', trim($type));
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * @return Reclamation[]
     */
    public function findForUser(User $user): array
    {
        return $this->createQueryBuilder('r')
            ->andWhere('r.user = :user OR LOWER(r.emailClient) = :email')
            ->setParameter('user', $user)
            ->setParameter('email', strtolower((string) $user->getEmail()))
            ->orderBy('r.dateEnvoi', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function countByStatusValue(string $status): int
    {
        return (int) $this->createQueryBuilder('r')
            ->select('COUNT(r.id)')
            ->andWhere('r.statut = :status')
            ->setParameter('status', $status)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countForUser(int $userId): int
    {
        if ($userId <= 0) {
            return 0;
        }

        return (int) $this->createQueryBuilder('r')
            ->select('COUNT(r.id)')
            ->leftJoin('r.user', 'u')
            ->andWhere('u.id = :userId')
            ->setParameter('userId', $userId)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * @return Reclamation[]
     */
    public function findForUserById(int $userId): array
    {
        if ($userId <= 0) {
            return [];
        }

        return $this->createQueryBuilder('r')
            ->leftJoin('r.user', 'u')
            ->andWhere('u.id = :userId')
            ->setParameter('userId', $userId)
            ->orderBy('r.dateEnvoi', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
