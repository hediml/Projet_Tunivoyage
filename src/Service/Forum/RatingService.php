<?php

namespace App\Service\Forum;

use App\Entity\Forum\Post;
use App\Entity\Forum\Rating;
use App\Entity\Utilisateur\User;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Service centralise pour la gestion des notes/ratings des posts.
 * Encapsule toute la logique metier du systeme de rating.
 */
class RatingService
{
    public const MIN_RATING = 1;
    public const MAX_RATING = 5;

    public function __construct(
        private readonly ?EntityManagerInterface $em = null,
    ) {
    }

    /**
     * Soumet ou met a jour une note pour un post.
     *
     * @return array{success: bool, average: float, count: int, userRating: int, message?: string, distribution: array<int, int>}
     *
     * @throws \InvalidArgumentException
     */
    public function submitRating(Post $post, User $user, int $value): array
    {
        $this->validateRatingValue($value);
        $em = $this->requireEntityManager();

        $existingRating = $this->findUserRatingForPost($post, $user);

        if ($existingRating) {
            $existingRating->setValue($value);
        } else {
            $rating = new Rating();
            $rating->setPost($post)
                ->setUser($user)
                ->setValue($value);
            $em->persist($rating);
        }

        $em->flush();

        return $this->buildStatsPayload($post, $value);
    }

    /**
     * Recupere la note de l'utilisateur pour un post (s'il en a une).
     */
    public function getUserRating(Post $post, User $user): ?int
    {
        $rating = $this->findUserRatingForPost($post, $user);

        return $rating?->getValue();
    }

    /**
     * Supprime la note d'un utilisateur pour un post.
     */
    public function deleteRating(Post $post, User $user): bool
    {
        $em = $this->requireEntityManager();
        $rating = $this->findUserRatingForPost($post, $user);

        if (!$rating) {
            return false;
        }

        $em->remove($rating);
        $em->flush();

        return true;
    }

    /**
     * Recupere les posts les mieux notes (top ratings).
     *
     * @return array<Post>
     */
    public function getTopRatedPosts(int $limit = 10, ?float $minAverage = null): array
    {
        $query = $this->requireEntityManager()->createQuery(
            'SELECT p, AVG(r.value) as avg_rating, COUNT(r.id) as rating_count
             FROM App\Entity\Forum\Post p
             LEFT JOIN p.ratings r
             GROUP BY p.id
             ORDER BY avg_rating DESC, rating_count DESC'
        )->setMaxResults($limit);

        $results = $query->getResult();

        $posts = [];
        foreach ($results as $row) {
            $post = $row[0];
            $avg = (float) ($row['avg_rating'] ?? 0);

            if ($minAverage && $avg < $minAverage) {
                continue;
            }

            $posts[] = $post;
        }

        return $posts;
    }

    public function validate(int $value): bool
    {
        if ($value < self::MIN_RATING || $value > self::MAX_RATING) {
            throw new \InvalidArgumentException(
                sprintf(
                    'La note doit etre entre %d et %d, %d recu.',
                    self::MIN_RATING,
                    self::MAX_RATING,
                    $value
                )
            );
        }
        return true;
    }

    private function validateRatingValue(int $value): void
    {
        $this->validate($value);
    }

    private function findUserRatingForPost(Post $post, User $user): ?Rating
    {
        return $this->requireEntityManager()->getRepository(Rating::class)->findOneBy([
            'post' => $post,
            'user' => $user,
        ]);
    }

    private function requireEntityManager(): EntityManagerInterface
    {
        if (!$this->em instanceof EntityManagerInterface) {
            throw new \LogicException('EntityManager non configure.');
        }

        return $this->em;
    }

    /**
     * @return array{success: bool, average: float, count: int, userRating?: int, distribution: array<int, int>}
     */
    private function buildStatsPayload(Post $post, ?int $userRating = null): array
    {
        $ratings = $post->getRatings();
        $count = count($ratings);

        $stats = [
            'success' => true,
            'average' => 0.0,
            'count' => $count,
            'distribution' => [
                1 => 0,
                2 => 0,
                3 => 0,
                4 => 0,
                5 => 0,
            ],
        ];

        if ($count > 0) {
            $sum = 0;
            foreach ($ratings as $rating) {
                $value = $rating->getValue();
                $sum += $value;
                ++$stats['distribution'][$value];
            }

            $stats['average'] = round($sum / $count, 2);
        }

        if ($userRating !== null) {
            $stats['userRating'] = $userRating;
        }

        return $stats;
    }
}
