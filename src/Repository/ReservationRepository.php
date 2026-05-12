<?php

namespace App\Repository;

use App\Entity\Reservation\Reservation;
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
     * @return array<int, array{label: string, ym: string, total: int}>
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
            $key = $this->extractYearMonthKey($row['dateReservation'] ?? null);
            if (null === $key) {
                continue;
            }

            $indexed[$key] = ($indexed[$key] ?? 0) + 1;
        }

        $result = [];
        for ($i = 0; $i < $months; ++$i) {
            $current = $start->modify('+'.$i.' month');
            $key = $current->format('Y-m');
            $result[] = [
                'ym' => $key,
                'label' => $current->format('M Y'),
                'total' => $indexed[$key] ?? 0,
            ];
        }

        return $result;
    }

    private function extractYearMonthKey(mixed $dateValue): ?string
    {
        if ($dateValue instanceof \DateTimeInterface) {
            return $dateValue->format('Y-m');
        }

        if (is_string($dateValue) && preg_match('/^(\d{4}-\d{2})/', $dateValue, $matches)) {
            return $matches[1];
        }

        return null;
    }

    /**
     * Find reservations for a client (by email OR name) whose destination name matches a keyword (fuzzy LIKE).
     * Returns up to 5 matching reservations ordered by date DESC.
     *
     * @return Reservation[]
     */
    public function findByClientForDestination(string $email, string $clientName, string $destinationKeyword): array
    {
        $qb = $this->createQueryBuilder('r')
            ->leftJoin('r.destination', 'd')
            ->addSelect('d')
            ->andWhere('d.nom LIKE :dest')
            ->setParameter('dest', '%' . $destinationKeyword . '%')
            ->orderBy('r.dateReservation', 'DESC')
            ->setMaxResults(5);

        if ($email !== '') {
            $qb->andWhere('r.email LIKE :email OR r.nomClient LIKE :name')
               ->setParameter('email', '%' . $email . '%')
               ->setParameter('name', '%' . $clientName . '%');
        } elseif ($clientName !== '') {
            $qb->andWhere('r.nomClient LIKE :name')
               ->setParameter('name', '%' . $clientName . '%');
        }

        return $qb->getQuery()->getResult();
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

    /**
     * @return array<int, array{date: \DateTimeInterface, title: string, statut: string, participants: int, id: int}>
     */
    public function findCalendarEventsByUser(int $userId): array
    {
        $results = $this->createQueryBuilder('r')
            ->select('r.id AS id, r.dateReservation AS date, r.statut AS statut, r.participants AS participants, d.nom AS title')
            ->leftJoin('r.destination', 'd')
            ->andWhere('r.userId = :userId')
            ->setParameter('userId', $userId)
            ->orderBy('r.dateReservation', 'ASC')
            ->getQuery()
            ->getArrayResult();

        return array_map(static function (array $row) {
            return [
                'id'           => (int) $row['id'],
                'date'         => $row['date'],
                'statut'       => $row['statut'],
                'participants' => (int) $row['participants'],
                'title'        => $row['title'] ?? 'Reservation',
            ];
        }, $results);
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
            ->andWhere('r.userId = :userId')
            ->setParameter('userId', $userId)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * @return Reservation[]
     */
    public function findForUserById(int $userId): array
    {
        if ($userId <= 0) {
            return [];
        }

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
     * @return Reservation[]
     */
    public function findAllOrdered(): array
    {
        return $this->createQueryBuilder('r')
            ->leftJoin('r.destination', 'd')
            ->addSelect('d')
            ->orderBy('r.dateReservation', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
