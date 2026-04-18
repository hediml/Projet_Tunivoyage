<?php

namespace App\Repository;

<<<<<<< HEAD
use App\Entity\Destination\TypeDestination;
=======
use App\Entity\TypeDestination;
>>>>>>> origin/HEDI_WEB1
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<TypeDestination>
 */
class TypeDestinationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, TypeDestination::class);
    }
}
