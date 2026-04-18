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
<<<<<<< HEAD
    private const MIN_ASSISTANT_TOKEN_LENGTH = 3;

=======
>>>>>>> origin/HEDI_WEB1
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
<<<<<<< HEAD

    /**
     * @return Materiel[]
     */
    public function findAvailableForAssistant(int $limit = 6): array
    {
        return $this->createQueryBuilder('m')
            ->leftJoin('m.categorie', 'c')
            ->addSelect('c')
            ->andWhere('m.quantite > 0')
            ->orderBy('m.id', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return Materiel[]
     */
    public function findAssistantMatches(string $query, int $limit = 6, bool $fallbackWhenNoToken = false): array
    {
        $normalizedQuery = trim(mb_strtolower($query));
        $tokens = $this->extractAssistantTokens($normalizedQuery);

        if ($normalizedQuery === '') {
            return $this->findAvailableForAssistant($limit);
        }

        if ($tokens === []) {
            return $fallbackWhenNoToken ? $this->findAvailableForAssistant($limit) : [];
        }

        $qb = $this->createQueryBuilder('m')
            ->leftJoin('m.categorie', 'c')
            ->addSelect('c')
            ->andWhere('m.quantite > 0')
            ->setMaxResults($limit);

        $orX = $qb->expr()->orX();
        $scoreParts = [
            '(CASE WHEN LOWER(m.nom) LIKE :fullQuery THEN 120 ELSE 0 END)',
            '(CASE WHEN LOWER(m.description) LIKE :fullQuery THEN 40 ELSE 0 END)',
            '(CASE WHEN LOWER(c.service) LIKE :fullQuery THEN 35 ELSE 0 END)',
        ];

        $qb->setParameter('fullQuery', '%' . $normalizedQuery . '%');

        foreach ($tokens as $index => $token) {
            $parameter = 'assistantToken' . $index;
            $likeValue = '%' . $token . '%';

            $orX->add(sprintf('LOWER(m.nom) LIKE :%s', $parameter));
            $orX->add(sprintf('LOWER(m.description) LIKE :%s', $parameter));
            $orX->add(sprintf('LOWER(c.service) LIKE :%s', $parameter));

            $scoreParts[] = sprintf('(CASE WHEN LOWER(m.nom) LIKE :%1$s THEN 48 ELSE 0 END)', $parameter);
            $scoreParts[] = sprintf('(CASE WHEN LOWER(m.description) LIKE :%1$s THEN 16 ELSE 0 END)', $parameter);
            $scoreParts[] = sprintf('(CASE WHEN LOWER(c.service) LIKE :%1$s THEN 18 ELSE 0 END)', $parameter);

            $qb->setParameter($parameter, $likeValue);
        }

        return $qb
            ->andWhere($orX)
            ->addSelect(implode(' + ', $scoreParts) . ' AS HIDDEN assistantScore')
            ->orderBy('assistantScore', 'DESC')
            ->addOrderBy('m.quantite', 'DESC')
            ->addOrderBy('m.nom', 'ASC')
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

            // A simple singular variant catches common FR/EN plural forms.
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

        $matches = (int) $this->createQueryBuilder('m')
            ->select('COUNT(m.id)')
            ->leftJoin('m.categorie', 'c')
            ->andWhere('m.quantite > 0')
            ->andWhere('LOWER(m.nom) LIKE :token OR LOWER(m.description) LIKE :token OR LOWER(c.service) LIKE :token')
            ->setParameter('token', '%' . $token . '%')
            ->getQuery()
            ->getSingleScalarResult();

        return $matches > 0;
    }
=======
>>>>>>> origin/HEDI_WEB1
}
