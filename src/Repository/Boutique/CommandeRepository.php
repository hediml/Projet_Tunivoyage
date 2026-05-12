<?php

namespace App\Repository\Boutique;

use App\Entity\Boutique\Commande;
use App\Entity\Utilisateur\User;
use Doctrine\DBAL\Types\Types;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Commande>
 */
class CommandeRepository extends ServiceEntityRepository
{
    private const EXCLUDED_STATUSES_FOR_STATS = ['PANIER_SAUVE', 'ANNULEE'];

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Commande::class);
    }

    /**
     * @return Commande[]
     */
    public function findForAdmin(?string $status = null, ?string $search = null): array
    {
        $qb = $this->createQueryBuilder('c')
            ->leftJoin('c.user', 'u')
            ->leftJoin('c.lignes', 'l')
            ->leftJoin('l.materiel', 'm')
            ->addSelect('u', 'l', 'm')
            ->orderBy('c.dateCommande', 'DESC');

        if ($status) {
            $qb->andWhere('c.statut = :status')->setParameter('status', strtoupper(trim($status)));
        }

        if ($search) {
            $term = '%'.mb_strtolower(trim($search)).'%';
            $qb
                ->andWhere('LOWER(c.reference) LIKE :term OR LOWER(c.nom) LIKE :term OR LOWER(c.prenom) LIKE :term OR LOWER(c.email) LIKE :term')
                ->setParameter('term', $term);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * @return Commande[]
     */
    public function findForUser(User $user): array
    {
        return $this->createQueryBuilder('c')
            ->leftJoin('c.lignes', 'l')
            ->leftJoin('l.materiel', 'm')
            ->addSelect('l', 'm')
            ->andWhere('c.user = :user OR LOWER(c.email) = :email')
            ->setParameter('user', $user)
            ->setParameter('email', strtolower((string) $user->getEmail()))
            ->orderBy('c.dateCommande', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return array<int, array{year_month: string, orders_count: int, total_sales: float, units_sold: int}>
     */
    public function findMonthlySalesStats(int $months = 6): array
    {
        $startDate = (new \DateTimeImmutable('first day of this month 00:00:00'))
            ->modify('-'.max(1, $months - 1).' months');

        $orders = $this->createQueryBuilder('c')
            ->leftJoin('c.lignes', 'l')
            ->addSelect('l')
            ->andWhere('c.dateCommande IS NOT NULL')
            ->andWhere('c.dateCommande >= :startDate')
            ->andWhere('c.statut NOT IN (:excludedStatuses)')
            ->setParameter('startDate', $startDate, Types::DATETIME_IMMUTABLE)
            ->setParameter('excludedStatuses', self::EXCLUDED_STATUSES_FOR_STATS)
            ->getQuery()
            ->getResult();

        $bucket = [];

        foreach ($orders as $order) {
            if (!$order instanceof Commande) {
                continue;
            }

            $date = $order->getDateCommande();
            if (!$date instanceof \DateTimeInterface) {
                continue;
            }

            $yearMonth = $date->format('Y-m');
            if (!isset($bucket[$yearMonth])) {
                $bucket[$yearMonth] = [
                    'year_month' => $yearMonth,
                    'orders_count' => 0,
                    'total_sales' => 0.0,
                    'units_sold' => 0,
                ];
            }

            ++$bucket[$yearMonth]['orders_count'];
            $bucket[$yearMonth]['total_sales'] += (float) ($order->getMontantTTC() ?? 0.0);

            foreach ($order->getLignes() as $ligne) {
                $bucket[$yearMonth]['units_sold'] += (int) ($ligne->getQuantite() ?? 0);
            }
        }

        ksort($bucket);

        return array_map(static fn (array $row): array => [
            'year_month' => (string) $row['year_month'],
            'orders_count' => (int) $row['orders_count'],
            'total_sales' => round((float) $row['total_sales'], 2),
            'units_sold' => (int) $row['units_sold'],
        ], array_values($bucket));
    }

    /**
     * @return array<int, array{product_name: string, total_quantity: int, total_sales: float}>
     */
    public function findTopProductSales(int $months = 6, int $limit = 6): array
    {
        $startDate = (new \DateTimeImmutable('first day of this month 00:00:00'))
            ->modify('-'.max(1, $months - 1).' months');

        $rows = $this->createQueryBuilder('c')
            ->select('m.nom AS product_name')
            ->addSelect('COALESCE(SUM(l.quantite), 0) AS total_quantity')
            ->addSelect('COALESCE(SUM(l.sousTotal), 0) AS total_sales')
            ->innerJoin('c.lignes', 'l')
            ->innerJoin('l.materiel', 'm')
            ->andWhere('c.dateCommande IS NOT NULL')
            ->andWhere('c.dateCommande >= :startDate')
            ->andWhere('c.statut NOT IN (:excludedStatuses)')
            ->setParameter('startDate', $startDate, Types::DATETIME_IMMUTABLE)
            ->setParameter('excludedStatuses', self::EXCLUDED_STATUSES_FOR_STATS)
            ->groupBy('m.id')
            ->orderBy('total_quantity', 'DESC')
            ->addOrderBy('product_name', 'ASC')
            ->setMaxResults(max(1, $limit))
            ->getQuery()
            ->getArrayResult();

        return array_map(static fn (array $row): array => [
            'product_name' => (string) $row['product_name'],
            'total_quantity' => (int) $row['total_quantity'],
            'total_sales' => round((float) $row['total_sales'], 2),
        ], $rows);
    }

    public function countByStatus(string $status): int
    {
        return (int) $this->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->andWhere('c.statut = :status')
            ->setParameter('status', strtoupper(trim($status)))
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countForUser(int $userId): int
    {
        if ($userId <= 0) {
            return 0;
        }

        return (int) $this->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->leftJoin('c.user', 'u')
            ->andWhere('u.id = :userId')
            ->setParameter('userId', $userId)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * @return Commande[]
     */
    public function findForUserById(int $userId): array
    {
        if ($userId <= 0) {
            return [];
        }

        return $this->createQueryBuilder('c')
            ->leftJoin('c.lignes', 'l')
            ->leftJoin('l.materiel', 'm')
            ->leftJoin('c.user', 'u')
            ->addSelect('l', 'm')
            ->andWhere('u.id = :userId')
            ->setParameter('userId', $userId)
            ->orderBy('c.dateCommande', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return Commande[]
     */
    public function findAllOrdered(): array
    {
        return $this->createQueryBuilder('c')
            ->leftJoin('c.user', 'u')
            ->leftJoin('c.lignes', 'l')
            ->leftJoin('l.materiel', 'm')
            ->addSelect('u', 'l', 'm')
            ->orderBy('c.dateCommande', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
