<?php

namespace App\Repository\Boutique;

use App\Entity\Boutique\Commande;
<<<<<<< HEAD
use App\Entity\Utilisateur\User;
=======
use App\Entity\User;
>>>>>>> origin/HEDI_WEB1
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Commande>
 */
class CommandeRepository extends ServiceEntityRepository
{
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
<<<<<<< HEAD

    public function countForUser(User $user): int
    {
        return (int) $this->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->andWhere('c.user = :user OR LOWER(c.email) = :email')
            ->setParameter('user', $user)
            ->setParameter('email', strtolower((string) $user->getEmail()))
            ->getQuery()
            ->getSingleScalarResult();
    }
=======
>>>>>>> origin/HEDI_WEB1
}
