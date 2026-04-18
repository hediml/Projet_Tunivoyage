<?php

namespace App\Repository\Forum;

use App\Entity\Forum\BadWord;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<BadWord>
 */
class BadWordRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, BadWord::class);
    }

    /**
     * @return array<int, array{word: string, action: string}>
     */
    public function findActiveWords(): array
    {
        return $this->createQueryBuilder('b')
            ->select('b.word', 'b.action')
            ->where('b.isActive = :active')
            ->setParameter('active', true)
            ->getQuery()
            ->getArrayResult();
    }
}
