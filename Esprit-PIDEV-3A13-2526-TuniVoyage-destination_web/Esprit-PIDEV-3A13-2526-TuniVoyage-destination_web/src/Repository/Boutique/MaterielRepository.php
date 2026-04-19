<?php

namespace App\Repository\Boutique;

use App\Entity\Boutique\Categorie;
use App\Entity\Boutique\Materiel;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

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
    public function findByFilters(?string $search = null, ?Categorie $categorie = null, bool $onlyAvailable = false): array
    {
        $qb = $this->createQueryBuilder('m')
            ->leftJoin('m.categorie', 'c')
            ->addSelect('c')
            ->orderBy('m.id', 'DESC');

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
