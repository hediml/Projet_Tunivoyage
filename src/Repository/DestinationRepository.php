<?php

namespace App\Repository;

use App\Entity\Destination\Destination;
use App\Entity\Utilisateur\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Destination>
 */
class DestinationRepository extends ServiceEntityRepository
{
    private const MIN_ASSISTANT_TOKEN_LENGTH = 3;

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
    public function findMostReservedDestinations(int $limit = 5, bool $visibleOnly = false): array
    {
        $qb = $this->createQueryBuilder('d')
            ->select('d.nom AS name, COUNT(r.id) AS reservations_count')
            ->leftJoin('d.reservations', 'r')
            ->groupBy('d.id, d.nom')
            ->orderBy('reservations_count', 'DESC')
            ->addOrderBy('d.nom', 'ASC')
            ->setMaxResults($limit);

        if ($visibleOnly) {
            $qb
                ->andWhere('d.statut != :archive')
                ->setParameter('archive', 'Archive');
        }

        return array_map(static fn (array $row): array => [
            'name' => (string) $row['name'],
            'reservations_count' => (int) $row['reservations_count'],
        ], $qb->getQuery()->getArrayResult());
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
     * @return Destination[]
     */
    public function findFavoritesForUser(User $user): array
    {
        return $this->createQueryBuilder('d')
            ->innerJoin('d.favoritedBy', 'u')
            ->leftJoin('d.typeDestination', 't')
            ->addSelect('t')
            ->andWhere('u = :user')
            ->andWhere('d.statut != :archive')
            ->setParameter('user', $user)
            ->setParameter('archive', 'Archive')
            ->orderBy('d.dateVoyage', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return array<int, array{statut: string, total: int}>
     */
    public function countByStatus(bool $visibleOnly = false): array
    {
        $qb = $this->createQueryBuilder('d')
            ->select('COALESCE(d.statut, :unknown) AS statut, COUNT(d.id) AS total')
            ->setParameter('unknown', 'Inconnu')
            ->groupBy('d.statut')
            ->orderBy('total', 'DESC')
            ->setMaxResults(10);

        if ($visibleOnly) {
            $qb
                ->andWhere('d.statut != :archive')
                ->setParameter('archive', 'Archive');
        }

        return array_map(static fn (array $row): array => [
            'statut' => (string) $row['statut'],
            'total' => (int) $row['total'],
        ], $qb->getQuery()->getArrayResult());
    }

    /**
     * @return array<int, array{label: string, total: int}>
     */
    public function countByRegion(int $limit = 8, bool $visibleOnly = false): array
    {
        $qb = $this->createQueryBuilder('d')
            ->select('COALESCE(d.region, :unknown) AS label, COUNT(d.id) AS total')
            ->setParameter('unknown', 'Sans region')
            ->groupBy('d.region')
            ->orderBy('total', 'DESC')
            ->addOrderBy('label', 'ASC')
            ->setMaxResults($limit);

        if ($visibleOnly) {
            $qb
                ->andWhere('d.statut != :archive')
                ->setParameter('archive', 'Archive');
        }

        return array_map(static fn (array $row): array => [
            'label' => (string) $row['label'],
            'total' => (int) $row['total'],
        ], $qb->getQuery()->getArrayResult());
    }

    /**
     * @return array<int, array{label: string, total: int}>
     */
    public function countByType(int $limit = 8, bool $visibleOnly = false): array
    {
        $qb = $this->createQueryBuilder('d')
            ->select('COALESCE(t.nom, :unknown) AS label, COUNT(d.id) AS total')
            ->leftJoin('d.typeDestination', 't')
            ->setParameter('unknown', 'Sans type')
            ->groupBy('t.nom')
            ->orderBy('total', 'DESC')
            ->addOrderBy('label', 'ASC')
            ->setMaxResults($limit);

        if ($visibleOnly) {
            $qb
                ->andWhere('d.statut != :archive')
                ->setParameter('archive', 'Archive');
        }

        return array_map(static fn (array $row): array => [
            'label' => (string) $row['label'],
            'total' => (int) $row['total'],
        ], $qb->getQuery()->getArrayResult());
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
    public function findMostFavoritedDestinations(int $limit = 5, bool $visibleOnly = false): array
    {
        $qb = $this->createQueryBuilder('d')
            ->select('d.nom AS name, COUNT(u.id) AS favorites_count')
            ->innerJoin('d.favoritedBy', 'u')
            ->groupBy('d.id, d.nom')
            ->orderBy('favorites_count', 'DESC')
            ->addOrderBy('d.nom', 'ASC')
            ->setMaxResults($limit);

        if ($visibleOnly) {
            $qb
                ->andWhere('d.statut != :archive')
                ->setParameter('archive', 'Archive');
        }

        return array_map(static fn (array $row): array => [
            'name' => (string) $row['name'],
            'favorites_count' => (int) $row['favorites_count'],
        ], $qb->getQuery()->getArrayResult());
    }

    public function countFavoritesTotal(bool $visibleOnly = false): int
    {
        return $this->getFavoritesSummary($visibleOnly)['total_links'];
    }

    public function countDistinctFavoritingUsers(bool $visibleOnly = false): int
    {
        return $this->getFavoritesSummary($visibleOnly)['distinct_users'];
    }

    public function countDistinctFavoritedDestinations(bool $visibleOnly = false): int
    {
        return $this->getFavoritesSummary($visibleOnly)['distinct_destinations'];
    }

    /**
     * @return array{total_links: int, distinct_users: int, distinct_destinations: int}
     */
    public function getFavoritesSummary(bool $visibleOnly = false): array
    {
        $sql = <<<'SQL'
            SELECT
                COUNT(*) AS total_links,
                COUNT(DISTINCT udf.user_id) AS distinct_users,
                COUNT(DISTINCT udf.destination_id) AS distinct_destinations
            FROM user_favorite_destination udf
            %s
        SQL;

        $whereClause = $visibleOnly
            ? "WHERE udf.destination_id IN (SELECT d.id FROM destination d WHERE d.statut != 'Archive')"
            : '';

        try {
            $row = $this->getEntityManager()->getConnection()->fetchAssociative(sprintf($sql, $whereClause));
        } catch (\Throwable) {
            $row = false;
        }

        return [
            'total_links' => (int) ($row['total_links'] ?? 0),
            'distinct_users' => (int) ($row['distinct_users'] ?? 0),
            'distinct_destinations' => (int) ($row['distinct_destinations'] ?? 0),
        ];
    }

    /**
     * @return Destination[]
     */
    public function findAssistantMatches(string $query, int $limit = 6, bool $fallbackWhenNoToken = false): array
    {
        $normalizedQuery = trim(mb_strtolower($query));
        $tokens = $this->extractAssistantTokens($normalizedQuery);

        if ($normalizedQuery === '') {
            return $this->findVisibleForFront($limit);
        }

        if ($tokens === []) {
            return $fallbackWhenNoToken ? $this->findVisibleForFront($limit) : [];
        }

        $qb = $this->createQueryBuilder('d')
            ->leftJoin('d.typeDestination', 't')
            ->addSelect('t')
            ->andWhere('d.statut != :archive')
            ->setParameter('archive', 'Archive')
            ->setMaxResults($limit);

        $orX = $qb->expr()->orX();
        $scoreParts = [
            '(CASE WHEN LOWER(d.nom) LIKE :fullQuery THEN 120 ELSE 0 END)',
            '(CASE WHEN LOWER(d.ville) LIKE :fullQuery THEN 90 ELSE 0 END)',
            '(CASE WHEN LOWER(d.region) LIKE :fullQuery THEN 55 ELSE 0 END)',
            '(CASE WHEN LOWER(t.nom) LIKE :fullQuery THEN 45 ELSE 0 END)',
            '(CASE WHEN LOWER(d.description) LIKE :fullQuery THEN 25 ELSE 0 END)',
        ];

        $qb->setParameter('fullQuery', '%' . $normalizedQuery . '%');

        foreach ($tokens as $index => $token) {
            $parameter = 'assistantToken' . $index;
            $likeValue = '%' . $token . '%';

            $orX->add(sprintf('LOWER(d.nom) LIKE :%s', $parameter));
            $orX->add(sprintf('LOWER(d.description) LIKE :%s', $parameter));
            $orX->add(sprintf('LOWER(d.ville) LIKE :%s', $parameter));
            $orX->add(sprintf('LOWER(d.region) LIKE :%s', $parameter));
            $orX->add(sprintf('LOWER(t.nom) LIKE :%s', $parameter));

            $scoreParts[] = sprintf('(CASE WHEN LOWER(d.nom) LIKE :%1$s THEN 42 ELSE 0 END)', $parameter);
            $scoreParts[] = sprintf('(CASE WHEN LOWER(d.ville) LIKE :%1$s THEN 30 ELSE 0 END)', $parameter);
            $scoreParts[] = sprintf('(CASE WHEN LOWER(d.region) LIKE :%1$s THEN 18 ELSE 0 END)', $parameter);
            $scoreParts[] = sprintf('(CASE WHEN LOWER(t.nom) LIKE :%1$s THEN 16 ELSE 0 END)', $parameter);
            $scoreParts[] = sprintf('(CASE WHEN LOWER(d.description) LIKE :%1$s THEN 8 ELSE 0 END)', $parameter);

            $qb->setParameter($parameter, $likeValue);
        }

        return $qb
            ->andWhere($orX)
            ->addSelect(implode(' + ', $scoreParts) . ' AS HIDDEN assistantScore')
            ->orderBy('assistantScore', 'DESC')
            ->addOrderBy('d.dateVoyage', 'ASC')
            ->addOrderBy('d.nom', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return array<int, string>
     */
    private function extractAssistantTokens(string $query): array
    {
        $parts = preg_split('/[^[:alnum:]\']+/u', $query) ?: [];
        $tokens = [];

        foreach ($parts as $part) {
            $token = trim($part, " \t\n\r\0\x0B'\"");
            if ($token === '' || mb_strlen($token) < self::MIN_ASSISTANT_TOKEN_LENGTH) {
                continue;
            }

            $tokens[] = $token;

            // Add a singular variant to better match plural user terms.
            if (mb_strlen($token) > 4 && str_ends_with($token, 's')) {
                $tokens[] = mb_substr($token, 0, -1);
            }
        }

        return $this->filterTokensByCatalogCoverage(array_values(array_unique($tokens)));
    }

    /**
     * @param array<int, string> $tokens
     * @return array<int, string>
     */
    private function filterTokensByCatalogCoverage(array $tokens): array
    {
        $covered = [];

        foreach ($tokens as $token) {
            if ($this->tokenExistsInCatalog($token)) {
                $covered[] = $token;
            }
        }

        return array_values(array_unique($covered));
    }

    private function tokenExistsInCatalog(string $token): bool
    {
        if ($token === '') {
            return false;
        }

        $matches = (int) $this->createQueryBuilder('d')
            ->select('COUNT(d.id)')
            ->leftJoin('d.typeDestination', 't')
            ->andWhere('d.statut != :archive')
            ->andWhere('LOWER(d.nom) LIKE :token OR LOWER(d.description) LIKE :token OR LOWER(d.ville) LIKE :token OR LOWER(d.region) LIKE :token OR LOWER(t.nom) LIKE :token')
            ->setParameter('archive', 'Archive')
            ->setParameter('token', '%' . $token . '%')
            ->getQuery()
            ->getSingleScalarResult();

        return $matches > 0;
    }
}
