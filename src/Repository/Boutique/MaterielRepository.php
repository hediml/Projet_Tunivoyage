<?php

namespace App\Repository\Boutique;

use App\Entity\Boutique\Categorie;
use App\Entity\Boutique\Materiel;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\ORM\QueryBuilder;

/**
 * @extends ServiceEntityRepository<Materiel>
 */
class MaterielRepository extends ServiceEntityRepository
{
    public const LOW_STOCK_THRESHOLD = 5;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Materiel::class);
    }

    /**
     * @return Materiel[]
     */
    public function findByFilters(?string $search = null, ?Categorie $categorie = null, bool $onlyAvailable = false, ?array $ids = null): array
    {
        $qb = $this->createQueryBuilder('m')
            ->leftJoin('m.categorie', 'c')
            ->addSelect('c')
            ->orderBy('m.id', 'DESC');

        if (is_array($ids) && $ids !== []) {
            $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn (int $id): bool => $id > 0)));
            if ($ids !== []) {
                $qb->andWhere('m.id IN (:ids)')->setParameter('ids', $ids);
            }
        }

        if ($search) {
            $qb
                ->andWhere('LOWER(m.nom) LIKE :search OR LOWER(m.description) LIKE :search')
                ->setParameter('search', '%'.mb_strtolower(trim($search)).'%');
        }

        if ($categorie instanceof Categorie) {
            $qb->andWhere('m.categorie = :categorie')->setParameter('categorie', $categorie);
        }

        if ($onlyAvailable) {
            $qb->andWhere('m.quantite > 0');
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * @param string[] $keywords
     * @return Materiel[]
     */
    public function findByIntentKeywords(array $keywords, ?Categorie $categorie = null, bool $onlyAvailable = true, int $limit = 48): array
    {
        $keywords = array_values(array_unique(array_filter(array_map('trim', $keywords), static fn (string $k): bool => $k !== '')));
        if ($keywords === []) {
            return [];
        }

        $qb = $this->createQueryBuilder('m')
            ->leftJoin('m.categorie', 'c')
            ->addSelect('c')
            ->orderBy('m.id', 'DESC')
            ->setMaxResults(max(1, $limit));

        if ($categorie instanceof Categorie) {
            $qb->andWhere('m.categorie = :categorie')->setParameter('categorie', $categorie);
        }

        if ($onlyAvailable) {
            $qb->andWhere('m.quantite > 0');
        }

        $this->applyKeywordsFilter($qb, $keywords);

        return $qb->getQuery()->getResult();
    }

    /**
     * @param string[] $keywords
     */
    private function applyKeywordsFilter(QueryBuilder $qb, array $keywords): void
    {
        $orX = $qb->expr()->orX();

        foreach ($keywords as $i => $kw) {
            $param = 'kw' . $i;
            $orX->add("LOWER(m.nom) LIKE :{$param}");
            $orX->add("LOWER(m.description) LIKE :{$param}");
            $orX->add("LOWER(c.service) LIKE :{$param}");
            $qb->setParameter($param, '%' . mb_strtolower($kw) . '%');
        }

        $qb->andWhere($orX);
    }

    /**
     * @return Materiel[]
     */
    public function findLowStockProducts(int $threshold = self::LOW_STOCK_THRESHOLD): array
    {
        return $this->createQueryBuilder('m')
            ->leftJoin('m.categorie', 'c')
            ->addSelect('c')
            ->andWhere('m.quantite < :threshold')
            ->setParameter('threshold', max(1, $threshold))
            ->orderBy('m.quantite', 'ASC')
            ->addOrderBy('m.nom', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
