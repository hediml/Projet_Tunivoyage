<?php

namespace App\Controller\Forum;

use App\Entity\Forum\Post;
use App\Entity\Utilisateur\User;
use App\Service\Forum\RatingService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/forum/rating')]
final class RatingController extends AbstractController
{
    public function __construct(
        private readonly RatingService $ratingService,
    ) {
    }

    /**
     * Soumet ou met à jour une note pour un post.
     *
     * @return JsonResponse{success: bool, average: float, count: int, userRating: int, message?: string}
     */
    #[Route('/{id}', name: 'app_forum_rate', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function rate(
        Request $request,
        Post $post,
        #[CurrentUser] ?User $user
    ): JsonResponse {
        try {
            $value = (int) $request->request->get('value', 0);

            $stats = $this->ratingService->submitRating($post, $user, $value);

            return $this->json([
                'success' => true,
                'average' => $stats['average'],
                'count' => $stats['count'],
                'userRating' => $value,
            ]);
        } catch (\InvalidArgumentException $e) {
            return $this->json(['error' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        }
    }

    /**
     * Récupère les statistiques de ratings pour un post.
     *
     * @return JsonResponse{average: float, count: int, distribution: array, userRating?: int}
     */
    #[Route('/stats/{id}', name: 'app_forum_rating_stats', methods: ['GET'])]
    public function getStats(
        Post $post,
        #[CurrentUser] ?User $user = null
    ): JsonResponse {
        $userRating = $user ? $this->ratingService->getUserRating($post, $user) : null;
        $stats = $this->ratingService->getRatingStats($post, $userRating);

        return $this->json($stats);
    }

    /**
     * Supprime la note d'un utilisateur pour un post.
     */
    #[Route('/{id}', name: 'app_forum_delete_rating', methods: ['DELETE'])]
    #[IsGranted('ROLE_USER')]
    public function deleteRating(
        Post $post,
        #[CurrentUser] ?User $user
    ): JsonResponse {
        $deleted = $this->ratingService->deleteRating($post, $user);

        if (!$deleted) {
            return $this->json(['error' => 'Aucune note trouvée'], Response::HTTP_NOT_FOUND);
        }

        $stats = $this->ratingService->getRatingStats($post);

        return $this->json([
            'success' => true,
            'message' => 'Note supprimée',
            'average' => $stats['average'],
            'count' => $stats['count'],
        ]);
    }

    /**
     * Récupère les posts les mieux notés.
     *
     * @return JsonResponse{posts: array<{id: int, content: string, average: float, count: int}>}
     */
    #[Route('/top-rated', name: 'app_forum_top_rated', methods: ['GET'])]
    public function getTopRated(Request $request): JsonResponse
    {
        $limit = (int) $request->query->get('limit', 10);
        $minAverage = $request->query->get('minAverage') ? (float) $request->query->get('minAverage') : null;

        $posts = $this->ratingService->getTopRatedPosts($limit, $minAverage);

        $data = [];
        foreach ($posts as $post) {
            $stats = $this->ratingService->getRatingStats($post);
            $data[] = [
                'id' => $post->getId(),
                'content' => substr($post->getContent(), 0, 100),
                'average' => $stats['average'],
                'count' => $stats['count'],
            ];
        }

        return $this->json(['posts' => $data]);
    }
}
