<?php

namespace App\Repository;

use App\Entity\Destination\Avis;
use App\Entity\Destination\Destination;
use App\Entity\Utilisateur\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Avis>
 */
class AvisRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Avis::class);
    }

    /**
     * @return Avis[]
     */
    public function findByDestination(Destination $destination): array
    {
        return $this->createQueryBuilder('a')
            ->leftJoin('a.user', 'u')
            ->addSelect('u')
            ->andWhere('a.destination = :destination')
            ->setParameter('destination', $destination)
            ->orderBy('a.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findOneByDestinationAndUser(Destination $destination, User $user): ?Avis
    {
        return $this->createQueryBuilder('a')
            ->andWhere('a.destination = :destination')
            ->andWhere('a.user = :user')
            ->setParameter('destination', $destination)
            ->setParameter('user', $user)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function getAverageForDestination(Destination $destination): ?float
    {
        $result = $this->createQueryBuilder('a')
            ->select('AVG(a.note) as average_note')
            ->andWhere('a.destination = :destination')
            ->setParameter('destination', $destination)
            ->getQuery()
            ->getSingleScalarResult();

        return null === $result ? null : round((float) $result, 1);
    }

    public function refreshDestinationAverage(Destination $destination): void
    {
        $average = $this->getAverageForDestination($destination);
        $destination->setNote($average);
    }

    /**
     * @return array<int, array{name: string, average_note: float, avis_count: int}>
     */
    public function findTopRatedDestinations(int $limit = 5): array
    {
        $rows = $this->createQueryBuilder('a')
            ->select('d.nom AS name, AVG(a.note) AS average_note, COUNT(a.id) AS avis_count')
            ->join('a.destination', 'd')
            ->groupBy('d.id, d.nom')
            ->orderBy('average_note', 'DESC')
            ->addOrderBy('avis_count', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getArrayResult();

        return array_map(static function (array $row): array {
            return [
                'name' => (string) $row['name'],
                'average_note' => round((float) $row['average_note'], 1),
                'avis_count' => (int) $row['avis_count'],
            ];
        }, $rows);
    }

    public function countForCurrentMonth(): int
    {
        $start = new \DateTime('first day of this month 00:00:00');
        $end = (clone $start)->modify('first day of next month');

        return (int) $this->createQueryBuilder('a')
            ->select('COUNT(a.id)')
            ->andWhere('a.createdAt >= :start')
            ->andWhere('a.createdAt < :end')
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * @return array<int, array{note: int, total: int}>
     */
    public function countByNote(bool $visibleOnly = false): array
    {
        $qb = $this->createQueryBuilder('a')
            ->select('a.note AS note, COUNT(a.id) AS total')
            ->groupBy('a.note')
            ->orderBy('a.note', 'ASC')
            ->setMaxResults(5);

        if ($visibleOnly) {
            $qb
                ->join('a.destination', 'd')
                ->andWhere('d.statut != :archive')
                ->setParameter('archive', 'Archive');
        }

        $indexed = [];
        foreach ($qb->getQuery()->getArrayResult() as $row) {
            $indexed[(int) $row['note']] = (int) $row['total'];
        }

        $result = [];
        for ($note = 1; $note <= 5; ++$note) {
            $result[] = [
                'note' => $note,
                'total' => $indexed[$note] ?? 0,
            ];
        }

        return $result;
    }

    public function getGlobalAverageNote(bool $visibleOnly = false): float
    {
        $qb = $this->createQueryBuilder('a')
            ->select('AVG(a.note)');

        if ($visibleOnly) {
            $qb
                ->join('a.destination', 'd')
                ->andWhere('d.statut != :archive')
                ->setParameter('archive', 'Archive');
        }

        return round((float) ($qb->getQuery()->getSingleScalarResult() ?? 0), 1);
    }

    public function countDistinctUsers(bool $visibleOnly = false): int
    {
        $qb = $this->createQueryBuilder('a')
            ->select('COUNT(DISTINCT u.id)')
            ->join('a.user', 'u');

        if ($visibleOnly) {
            $qb
                ->join('a.destination', 'd')
                ->andWhere('d.statut != :archive')
                ->setParameter('archive', 'Archive');
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    /**
     * @return array<int, array{label: string, total: int}>
     */
    public function countByMonth(int $months = 6, bool $visibleOnly = false): array
    {
        $months = max(1, $months);
        $start = new \DateTimeImmutable('first day of -'.($months - 1).' month 00:00:00');
        $qb = $this->createQueryBuilder('a')
            ->select('a.createdAt AS createdAt')
            ->andWhere('a.createdAt >= :start')
            ->setParameter('start', $start)
            ->orderBy('a.createdAt', 'ASC');

        if ($visibleOnly) {
            $qb
                ->join('a.destination', 'd')
                ->andWhere('d.statut != :archive')
                ->setParameter('archive', 'Archive');
        }

        $indexed = [];
        foreach ($qb->getQuery()->getArrayResult() as $row) {
            $date = $row['createdAt'] ?? null;
            if (!$date instanceof \DateTimeInterface) {
                continue;
            }

            $key = $date->format('Y-m');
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

    /**
     * @return Avis[]
     */
    public function findByUser(User $user): array
    {
        return $this->createQueryBuilder('a')
            ->leftJoin('a.destination', 'd')
            ->addSelect('d')
            ->andWhere('a.user = :user')
            ->setParameter('user', $user)
            ->orderBy('a.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
