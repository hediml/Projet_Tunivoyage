<?php

namespace App\Controller\Forum;

use App\Entity\Forum\Post;
use App\Entity\Forum\Rating;
use App\Entity\Utilisateur\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/forum/rating')]
final class RatingController extends AbstractController
{
    #[Route('/{id}', name: 'app_forum_rate', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function rate(
        Request $request,
        Post $post,
        EntityManagerInterface $em,
        #[CurrentUser] ?User $user
    ): JsonResponse {
        $value = (int) $request->request->get('value', 0);

        if ($value < 1 || $value > 5) {
            return $this->json(['error' => 'Note invalide'], 400);
        }

        // Chercher rating existant
        $existingRating = $em->getRepository(Rating::class)->findOneBy([
            'post' => $post,
            'user' => $user
        ]);

        if ($existingRating) {
            $existingRating->setValue($value);
        } else {
            $rating = new Rating();
            $rating->setPost($post)->setUser($user)->setValue($value);
            $em->persist($rating);
        }

        $em->flush();

        // Recalculer la moyenne
        $avg = $em->getRepository(Rating::class)->findAverageForPost((int) $post->getId());
        $count = count($post->getRatings());

        return $this->json([
            'success' => true,
            'average' => round($avg, 1),
            'count' => $count,
            'userRating' => $value
        ]);
    }
}
