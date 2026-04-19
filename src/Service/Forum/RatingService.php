<?php

namespace App\Service\Forum;

use App\Entity\Forum\Post;
use App\Entity\Forum\Rating;
use App\Entity\Utilisateur\User;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Service centralisé pour la gestion des notes/ratings des posts.
 * Encapsule toute la logique métier du système de rating.
 */
final class RatingService
{
    public const MIN_RATING = 1;
    public const MAX_RATING = 5;

    public function __construct(
        private readonly EntityManagerInterface $em,
    ) {
    }

    /**
     * Soumet ou met à jour une note pour un post.
     *
     * @param Post $post Le post à noter
     * @param User $user L'utilisateur qui note
     * @param int $value La note (1-5)
     *
     * @return array{success: bool, average: float, count: int, userRating: int, message?: string}
     *
     * @throws \InvalidArgumentException si la note est invalide
     */
    public function submitRating(Post $post, User $user, int $value): array
    {
        $this->validateRatingValue($value);

        $existingRating = $this->findUserRatingForPost($post, $user);

        if ($existingRating) {
            $existingRating->setValue($value);
        } else {
            $rating = new Rating();
            $rating->setPost($post)
                ->setUser($user)
                ->setValue($value);
            $this->em->persist($rating);
        }

        $this->em->flush();

        return $this->getRatingStats($post, $value);
    }

    /**
     * Récupère les statistiques de ratings pour un post.
     *
     * @param Post $post
     * @param int|null $userRating La note actuelle de l'utilisateur (optionnel)
     *
     * @return array{average: float, count: int, userRating?: int, distribution: array<int, int>}
     */
    public function getRatingStats(Post $post, ?int $userRating = null): array
    {
        $ratings = $post->getRatings();
        $count = count($ratings);

        $stats = [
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

        if ($count === 0) {
            return $stats;
        }

        $sum = 0;
        foreach ($ratings as $rating) {
            $value = $rating->getValue();
            $sum += $value;
            ++$stats['distribution'][$value];
        }

        $stats['average'] = round($sum / $count, 2);

        if ($userRating !== null) {
            $stats['userRating'] = $userRating;
        }

        return $stats;
    }

    /**
     * Récupère la note de l'utilisateur pour un post (s'il en a une).
     *
     * @param Post $post
     * @param User $user
     *
     * @return int|null
     */
    public function getUserRating(Post $post, User $user): ?int
    {
        $rating = $this->findUserRatingForPost($post, $user);

        return $rating?->getValue();
    }

    /**
     * Supprime la note d'un utilisateur pour un post.
     *
     * @param Post $post
     * @param User $user
     *
     * @return bool true si une note a été supprimée, false sinon
     */
    public function deleteRating(Post $post, User $user): bool
    {
        $rating = $this->findUserRatingForPost($post, $user);

        if (!$rating) {
            return false;
        }

        $this->em->remove($rating);
        $this->em->flush();

        return true;
    }

    /**
     * Récupère les posts les mieux notés (top ratings).
     *
     * @param int $limit Nombre max de posts
     * @param float|null $minAverage Note moyenne minimale
     *
     * @return array<Post>
     */
    public function getTopRatedPosts(int $limit = 10, ?float $minAverage = null): array
    {
        $query = $this->em->createQuery(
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

    /**
     * Valide qu'une valeur de note est correcte.
     *
     * @param int $value
     *
     * @throws \InvalidArgumentException
     */
    private function validateRatingValue(int $value): void
    {
        if ($value < self::MIN_RATING || $value > self::MAX_RATING) {
            throw new \InvalidArgumentException(
                sprintf(
                    'La note doit être entre %d et %d, %d reçu.',
                    self::MIN_RATING,
                    self::MAX_RATING,
                    $value
                )
            );
        }
    }

    /**
     * Trouve la note d'un utilisateur pour un post.
     *
     * @param Post $post
     * @param User $user
     *
     * @return Rating|null
     */
    private function findUserRatingForPost(Post $post, User $user): ?Rating
    {
        return $this->em->getRepository(Rating::class)->findOneBy([
            'post' => $post,
            'user' => $user,
        ]);
    }
}
