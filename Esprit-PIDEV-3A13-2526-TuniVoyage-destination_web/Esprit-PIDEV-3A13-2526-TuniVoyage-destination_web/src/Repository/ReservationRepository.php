<?php

namespace App\Repository;

use App\Entity\Reservation;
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

    /**
     * @return array<int, array{label: string, total: int}>
     */
    public function countByMonth(int $months = 6): array
    {
        $months = max(1, $months);
        $start = new \DateTimeImmutable('first day of -'.($months - 1).' month 00:00:00');
        $rows = $this->createQueryBuilder('r')
            ->select('r.dateReservation AS dateReservation')
            ->andWhere('r.dateReservation >= :start')
            ->setParameter('start', $start)
            ->orderBy('r.dateReservation', 'ASC')
            ->getQuery()
            ->getArrayResult();

        $indexed = [];
        foreach ($rows as $row) {
            $dateValue = $row['dateReservation'] ?? null;
            if (!$dateValue instanceof \DateTimeInterface) {
                continue;
            }

            $key = $dateValue->format('Y-m');
            $indexed[$key] = ($indexed[$key] ?? 0) + 1;
        }

        $result = [];
        for ($i = 0; $i < $months; ++$i) {
            $current = $start->modify('+'.$i.' month');
            $key = $current->format('Y-m');
            $result[] = [
                'label' => $current->format('M Y'),
                'total' => $indexed[$key] ?? 0,
            ];
        }

        return $result;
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
