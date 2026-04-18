<?php

namespace App\Repository;

<<<<<<< HEAD
use App\Entity\Reservation\Reservation;
=======
use App\Entity\Reservation;
>>>>>>> origin/HEDI_WEB1
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Reservation>
 */
class ReservationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Reservation::class);
    }

    /**
     * @return Reservation[]
     */
    public function findFiltered(?string $search, ?string $statut): array
    {
        $qb = $this->createQueryBuilder('r')
            ->leftJoin('r.destination', 'd')
            ->addSelect('d')
            ->orderBy('r.dateReservation', 'DESC');

        if ($search) {
            $qb
                ->andWhere('r.nomClient LIKE :search OR r.email LIKE :search OR d.nom LIKE :search')
                ->setParameter('search', '%'.$search.'%');
        }

        if ($statut) {
            $qb->andWhere('r.statut = :statut')->setParameter('statut', $statut);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * @return Reservation[]
     */
    public function findByUserId(int $userId): array
    {
        return $this->createQueryBuilder('r')
            ->leftJoin('r.destination', 'd')
            ->addSelect('d')
            ->andWhere('r.userId = :userId')
            ->setParameter('userId', $userId)
            ->orderBy('r.dateReservation', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return array<int, array{statut: string, total: int}>
     */
    public function countByStatus(): array
    {
        return $this->createQueryBuilder('r')
            ->select('r.statut AS statut, COUNT(r.id) AS total')
            ->groupBy('r.statut')
            ->getQuery()
            ->getArrayResult();
    }

    public function countForCurrentMonth(): int
    {
        $start = new \DateTime('first day of this month 00:00:00');
        $end = (clone $start)->modify('first day of next month');

        return (int) $this->createQueryBuilder('r')
            ->select('COUNT(r.id)')
            ->andWhere('r.dateReservation >= :start')
            ->andWhere('r.dateReservation < :end')
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function hasUserReservationForDestination(int $userId, int $destinationId): bool
    {
        return (int) $this->createQueryBuilder('r')
            ->select('COUNT(r.id)')
            ->andWhere('r.userId = :userId')
            ->andWhere('IDENTITY(r.destination) = :destinationId')
            ->setParameter('userId', $userId)
            ->setParameter('destinationId', $destinationId)
            ->getQuery()
            ->getSingleScalarResult() > 0;
    }
}
