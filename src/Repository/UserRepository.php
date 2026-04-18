<?php

namespace App\Repository;

<<<<<<< HEAD
use App\Entity\Utilisateur\User;
=======
use App\Entity\User;
>>>>>>> origin/HEDI_WEB1
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;

/**
 * @extends ServiceEntityRepository<User>
 */
class UserRepository extends ServiceEntityRepository implements PasswordUpgraderInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    public function findOneByEmailAddress(string $email): ?User
    {
        return $this->createQueryBuilder('u')
            ->andWhere('LOWER(u.email) = :email')
            ->setParameter('email', strtolower(trim($email)))
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * @return User[]
     */
    public function findAllExcept(int $excludedUserId): array
    {
        $qb = $this->createQueryBuilder('u')
            ->orderBy('u.username', 'ASC');

        if ($excludedUserId > 0) {
            $qb
                ->andWhere('u.id != :excludedUserId')
                ->setParameter('excludedUserId', $excludedUserId);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * @param int[] $userIds
     *
     * @return User[]
     */
    public function findByIds(array $userIds): array
    {
        $userIds = array_values(array_unique(array_filter(array_map('intval', $userIds), static fn (int $id): bool => $id > 0)));
        if ($userIds === []) {
            return [];
        }

        return $this->createQueryBuilder('u')
            ->andWhere('u.id IN (:userIds)')
            ->setParameter('userIds', $userIds)
            ->orderBy('u.username', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function upgradePassword(PasswordAuthenticatedUserInterface $user, string $newHashedPassword): void
    {
        if (!$user instanceof User) {
            throw new UnsupportedUserException(sprintf('Instances of "%s" are not supported.', $user::class));
        }

        $user->setPassword($newHashedPassword);

        /** @var EntityManagerInterface $em */
        $em = $this->getEntityManager();
        $em->persist($user);
        $em->flush();
    }
}
