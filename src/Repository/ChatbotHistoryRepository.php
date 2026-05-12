<?php

namespace App\Repository;

use App\Entity\ChatbotHistory;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ChatbotHistory>
 *
 * @method ChatbotHistory|null find($id, $lockMode = null, $lockVersion = null)
 * @method ChatbotHistory|null findOneBy(array $criteria, array $orderBy = null)
 * @method ChatbotHistory[]    findAll()
 * @method ChatbotHistory[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class ChatbotHistoryRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ChatbotHistory::class);
    }
}
