<?php

namespace App\Repository;

<<<<<<< HEAD
use App\Entity\Destination\Avis;
use App\Entity\Destination\Destination;
use App\Entity\Utilisateur\User;
=======
use App\Entity\Avis;
use App\Entity\Destination;
use App\Entity\User;
>>>>>>> origin/HEDI_WEB1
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
