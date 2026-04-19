<?php

namespace App\Repository\Boutique;

use App\Entity\Boutique\Categorie;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Categorie>
 */
class CategorieRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Categorie::class);
    }

    /**
     * @return Categorie[]
     */
    public function findAllAlphabetical(): array
    {
        return $this->createQueryBuilder('c')
            ->orderBy('c.service', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
