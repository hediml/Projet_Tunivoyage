<?php

namespace App\Repository;

use App\Entity\Destination;
use Doctrine\DBAL\ParameterType;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Destination>
 */
class DestinationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Destination::class);
    }

    /**
     * @return Destination[]
     */
    public function findByFilters(
        ?string $search,
        ?string $region,
        ?string $difficulte,
        ?int $typeId = null,
        ?string $ville = null,
        ?string $statut = null,
        ?string $dateFrom = null,
        ?string $dateTo = null,
        ?float $noteMin = null
    ): array
    {
        $qb = $this->createQueryBuilder('d')
            ->leftJoin('d.typeDestination', 't')
            ->addSelect('t')
            ->andWhere('d.statut != :archive')
            ->setParameter('archive', 'Archive')
            ->orderBy('d.dateVoyage', 'ASC');

        if ($search) {
            $qb
                ->andWhere('LOWER(d.nom) LIKE :search OR LOWER(d.description) LIKE :search OR LOWER(d.ville) LIKE :search')
                ->setParameter('search', '%'.mb_strtolower($search).'%');
        }

        if ($region) {
            $qb->andWhere('LOWER(d.region) = :region')->setParameter('region', mb_strtolower($region));
        }

        if ($difficulte) {
            $qb->andWhere('LOWER(d.difficulte) = :difficulte')->setParameter('difficulte', mb_strtolower($difficulte));
        }

        if ($typeId) {
            $qb->andWhere('t.id = :typeId')->setParameter('typeId', $typeId);
        }

        if ($ville) {
            $qb->andWhere('LOWER(d.ville) LIKE :ville')->setParameter('ville', '%'.mb_strtolower($ville).'%');
        }

        if ($statut) {
            $qb->andWhere('LOWER(d.statut) = :statut')->setParameter('statut', mb_strtolower($statut));
        }

        if ($dateFrom) {
            $qb->andWhere('d.dateVoyage >= :dateFrom')->setParameter('dateFrom', new \DateTime($dateFrom.' 00:00:00'));
        }

        if ($dateTo) {
            $qb->andWhere('d.dateVoyage <= :dateTo')->setParameter('dateTo', new \DateTime($dateTo.' 23:59:59'));
        }

        if (null !== $noteMin && '' !== (string) $noteMin) {
            $qb->andWhere('d.note >= :noteMin')->setParameter('noteMin', $noteMin);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * @return string[]
     */
    public function findDistinctRegions(): array
    {
        $rows = $this->createQueryBuilder('d')
            ->select('DISTINCT d.region AS value')
            ->andWhere('d.region IS NOT NULL')
            ->andWhere("TRIM(d.region) != ''")
            ->andWhere('d.statut != :archive')
            ->setParameter('archive', 'Archive')
            ->orderBy('d.region', 'ASC')
            ->getQuery()
            ->getArrayResult();

        return array_map(static fn (array $row): string => (string) $row['value'], $rows);
    }

    /**
     * @return string[]
     */
    public function findDistinctDifficultes(): array
    {
        $rows = $this->createQueryBuilder('d')
            ->select('DISTINCT d.difficulte AS value')
            ->andWhere('d.difficulte IS NOT NULL')
            ->andWhere("TRIM(d.difficulte) != ''")
            ->andWhere('d.statut != :archive')
            ->setParameter('archive', 'Archive')
            ->orderBy('d.difficulte', 'ASC')
            ->getQuery()
            ->getArrayResult();

        return array_map(static fn (array $row): string => (string) $row['value'], $rows);
    }

    /**
     * @return string[]
     */
    public function findDistinctStatuts(): array
    {
        $rows = $this->createQueryBuilder('d')
            ->select('DISTINCT d.statut AS value')
            ->andWhere('d.statut IS NOT NULL')
            ->andWhere("TRIM(d.statut) != ''")
            ->andWhere('d.statut != :archive')
            ->setParameter('archive', 'Archive')
            ->orderBy('d.statut', 'ASC')
            ->getQuery()
            ->getArrayResult();

        return array_map(static fn (array $row): string => (string) $row['value'], $rows);
    }

    /**
     * @return Destination[]
     */
    public function findVisibleForFront(int $limit = 3): array
    {
        return $this->createQueryBuilder('d')
            ->leftJoin('d.typeDestination', 't')
            ->addSelect('t')
            ->andWhere('d.statut != :archive')
            ->setParameter('archive', 'Archive')
            ->orderBy('d.dateVoyage', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function countVisibleForFront(): int
    {
        return (int) $this->createQueryBuilder('d')
            ->select('COUNT(d.id)')
            ->andWhere('d.statut != :archive')
            ->setParameter('archive', 'Archive')
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * @return array<int, array{name: string, reservations_count: int}>
     */
    public function findMostReservedDestinations(int $limit = 5): array
    {
        return $this->createQueryBuilder('d')
            ->select('d.nom AS name, COUNT(r.id) AS reservations_count')
            ->leftJoin('d.reservations', 'r')
            ->groupBy('d.id, d.nom')
            ->orderBy('reservations_count', 'DESC')
            ->addOrderBy('d.nom', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getArrayResult();
    }

    /**
     * @return Destination[]
     */
    public function findUpcomingTrips(int $limit = 6): array
    {
        return $this->createQueryBuilder('d')
            ->andWhere('d.statut != :archive')
            ->andWhere('d.dateVoyage >= :now')
            ->setParameter('archive', 'Archive')
            ->setParameter('now', new \DateTime())
            ->orderBy('d.dateVoyage', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return Destination[]
     */
    public function findVisibleForMonth(int $year, int $month): array
    {
        $start = new \DateTimeImmutable(sprintf('%04d-%02d-01 00:00:00', $year, $month));
        $end = $start->modify('first day of next month');

        return $this->createQueryBuilder('d')
            ->leftJoin('d.typeDestination', 't')
            ->addSelect('t')
            ->andWhere('d.statut != :archive')
            ->andWhere('d.dateVoyage >= :start')
            ->andWhere('d.dateVoyage < :end')
            ->setParameter('archive', 'Archive')
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->orderBy('d.dateVoyage', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return array<int, array{statut: string, total: int}>
     */
    public function countByStatus(): array
    {
        $rows = $this->createQueryBuilder('d')
            ->select('COALESCE(d.statut, :unknown) AS statut, COUNT(d.id) AS total')
            ->setParameter('unknown', 'Inconnu')
            ->groupBy('d.statut')
            ->orderBy('total', 'DESC')
            ->getQuery()
            ->getArrayResult();

        return array_map(static fn (array $row): array => [
            'statut' => (string) $row['statut'],
            'total' => (int) $row['total'],
        ], $rows);
    }

    /**
     * @return array<int, array{label: string, total: int}>
     */
    public function countByRegion(int $limit = 8): array
    {
        $rows = $this->createQueryBuilder('d')
            ->select('COALESCE(d.region, :unknown) AS label, COUNT(d.id) AS total')
            ->setParameter('unknown', 'Sans region')
            ->groupBy('d.region')
            ->orderBy('total', 'DESC')
            ->addOrderBy('label', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getArrayResult();

        return array_map(static fn (array $row): array => [
            'label' => (string) $row['label'],
            'total' => (int) $row['total'],
        ], $rows);
    }

    /**
     * @return array<int, array{label: string, total: int}>
     */
    public function countByType(int $limit = 8): array
    {
        $rows = $this->createQueryBuilder('d')
            ->select('COALESCE(t.nom, :unknown) AS label, COUNT(d.id) AS total')
            ->leftJoin('d.typeDestination', 't')
            ->setParameter('unknown', 'Sans type')
            ->groupBy('t.nom')
            ->orderBy('total', 'DESC')
            ->addOrderBy('label', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getArrayResult();

        return array_map(static fn (array $row): array => [
            'label' => (string) $row['label'],
            'total' => (int) $row['total'],
        ], $rows);
    }

    public function countArchived(): int
    {
        return (int) $this->createQueryBuilder('d')
            ->select('COUNT(d.id)')
            ->andWhere('d.statut = :archive')
            ->setParameter('archive', 'Archive')
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * @return array<int, array{name: string, favorites_count: int}>
     */
    public function findMostFavoritedDestinations(int $limit = 5): array
    {
        $sql = <<<SQL
            SELECT d.nom AS name, COUNT(ufd.destination_id) AS favorites_count
            FROM user_favorite_destination ufd
            INNER JOIN destination d ON d.id = ufd.destination_id
            GROUP BY d.id, d.nom
            ORDER BY favorites_count DESC, d.nom ASC
            LIMIT :limit
        SQL;

        $rows = $this->getEntityManager()->getConnection()->executeQuery($sql, [
            'limit' => $limit,
        ], [
            'limit' => ParameterType::INTEGER,
        ])->fetchAllAssociative();

        return array_map(static fn (array $row): array => [
            'name' => (string) $row['name'],
            'favorites_count' => (int) $row['favorites_count'],
        ], $rows);
    }

    public function countFavoritesTotal(): int
    {
        return (int) $this->getEntityManager()->getConnection()->fetchOne('SELECT COUNT(*) FROM user_favorite_destination');
    }

    public function countDistinctFavoritingUsers(): int
    {
        return (int) $this->getEntityManager()->getConnection()->fetchOne('SELECT COUNT(DISTINCT user_id) FROM user_favorite_destination');
    }

    public function countDistinctFavoritedDestinations(): int
    {
        return (int) $this->getEntityManager()->getConnection()->fetchOne('SELECT COUNT(DISTINCT destination_id) FROM user_favorite_destination');
    }
}
