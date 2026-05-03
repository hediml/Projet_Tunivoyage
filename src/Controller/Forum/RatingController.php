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

    #[Route('/{id}', name: 'app_forum_rate', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function rate(
        Request $request,
        Post $post,
        #[CurrentUser] ?User $user
    ): JsonResponse {
        if (!$user instanceof User) {
            return $this->json(['error' => 'Utilisateur non authentifie.'], Response::HTTP_UNAUTHORIZED);
        }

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

    #[Route('/stats/{id}', name: 'app_forum_rating_stats', methods: ['GET'])]
    public function getStats(
        Post $post,
        #[CurrentUser] ?User $user = null
    ): JsonResponse {
        $stats = $this->buildStatsFromPost($post);

        $userRating = $user ? $this->ratingService->getUserRating($post, $user) : null;
        if ($userRating !== null) {
            $stats['userRating'] = $userRating;
        }

        return $this->json($stats);
    }

    #[Route('/{id}', name: 'app_forum_delete_rating', methods: ['DELETE'])]
    #[IsGranted('ROLE_USER')]
    public function deleteRating(
        Post $post,
        #[CurrentUser] ?User $user
    ): JsonResponse {
        if (!$user instanceof User) {
            return $this->json(['error' => 'Utilisateur non authentifie.'], Response::HTTP_UNAUTHORIZED);
        }

        $deleted = $this->ratingService->deleteRating($post, $user);

        if (!$deleted) {
            return $this->json(['error' => 'Aucune note trouvee'], Response::HTTP_NOT_FOUND);
        }

        $stats = $this->buildStatsFromPost($post);

        return $this->json([
            'success' => true,
            'message' => 'Note supprimee',
            'average' => $stats['average'],
            'count' => $stats['count'],
        ]);
    }

    #[Route('/top-rated', name: 'app_forum_top_rated', methods: ['GET'])]
    public function getTopRated(Request $request): JsonResponse
    {
        $limit = (int) $request->query->get('limit', 10);
        $minAverage = $request->query->get('minAverage') ? (float) $request->query->get('minAverage') : null;
        $posts = $this->ratingService->getTopRatedPosts($limit, $minAverage);

        $data = [];
        foreach ($posts as $post) {
            $stats = $this->buildStatsFromPost($post);
            $data[] = [
                'id' => $post->getId(),
                'content' => substr($post->getContent(), 0, 100),
                'average' => $stats['average'],
                'count' => $stats['count'],
            ];
        }

        return $this->json(['posts' => $data]);
    }

    /**
     * @return array{average: float, count: int, distribution: array<int, int>}
     */
    private function buildStatsFromPost(Post $post): array
    {
        $ratings = $post->getRatings();
        $count = count($ratings);
        $distribution = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
        $sum = 0;

        foreach ($ratings as $rating) {
            $value = $rating->getValue();
            $sum += $value;
            ++$distribution[$value];
        }

        return [
            'average' => $count > 0 ? round($sum / $count, 2) : 0.0,
            'count' => $count,
            'distribution' => $distribution,
        ];
    }
}
