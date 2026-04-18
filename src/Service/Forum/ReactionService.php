<?php

namespace App\Service\Forum;

use App\Entity\Forum\Reaction;
<<<<<<< HEAD
use App\Entity\Utilisateur\User;
=======
use App\Entity\User;
>>>>>>> origin/HEDI_WEB1
use App\Repository\Forum\ReactionRepository;
use Doctrine\ORM\EntityManagerInterface;

final class ReactionService
{
    public function __construct(
        private readonly ReactionRepository $reactionRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function getDefinitions(): array
    {
        return Reaction::getDefinitions();
    }

    /**
     * @param int[] $targetIds
     *
     * @return array<int, array{reaction_counts: array<string, int>, current_reaction: ?string, reactions_total: int}>
     */
    public function buildStatsMap(string $targetType, array $targetIds, ?User $user = null): array
    {
        $targetIds = array_values(array_unique(array_filter(array_map('intval', $targetIds), static fn (int $id): bool => $id > 0)));
        if ($targetIds === [] || !Reaction::isSupportedTarget($targetType)) {
            return [];
        }

        $definitions = $this->getDefinitions();
        $counts = $this->reactionRepository->fetchCounts($targetType, $targetIds);
        $current = $user instanceof User && $user->getId()
            ? $this->reactionRepository->fetchCurrentUserReactions($targetType, $targetIds, (int) $user->getId())
            : [];

        $stats = [];
        foreach ($targetIds as $targetId) {
            $reactionCounts = array_fill_keys(array_keys($definitions), 0);
            $total = 0;

            foreach ($counts[$targetId] ?? [] as $reactionType => $count) {
                if (!array_key_exists($reactionType, $definitions)) {
                    continue;
                }

                $reactionCounts[$reactionType] = (int) $count;
                $total += (int) $count;
            }

            $stats[$targetId] = [
                'reaction_counts' => $reactionCounts,
                'current_reaction' => $current[$targetId] ?? null,
                'reactions_total' => $total,
            ];
        }

        return $stats;
    }

    /**
     * @return array{reaction_counts: array<string, int>, current_reaction: ?string, reactions_total: int}|string
     */
    public function toggle(string $targetType, int $targetId, User $user, string $reactionType): array|string
    {
        if ($targetId <= 0 || !Reaction::isSupportedTarget($targetType)) {
            return 'Reaction invalide.';
        }

        $normalizedReaction = Reaction::normalizeReaction($reactionType);
        if (null === $normalizedReaction) {
            return 'Reaction invalide.';
        }

        $existing = $this->reactionRepository->findOneBy([
            'targetType' => $targetType,
            'targetId' => $targetId,
            'user' => $user,
        ]);

        if ($existing instanceof Reaction && $existing->getReactionType() === $normalizedReaction) {
            $this->entityManager->remove($existing);
            $this->entityManager->flush();

            return $this->statsForTarget($targetType, $targetId, $user);
        }

        $reaction = $existing instanceof Reaction ? $existing : new Reaction();
        $reaction
            ->setUser($user)
            ->setTargetType($targetType)
            ->setTargetId($targetId)
            ->setReactionType($normalizedReaction);

        $this->entityManager->persist($reaction);
        $this->entityManager->flush();

        return $this->statsForTarget($targetType, $targetId, $user);
    }

    public function statsForTarget(string $targetType, int $targetId, ?User $user = null): array
    {
        return $this->buildStatsMap($targetType, [$targetId], $user)[$targetId] ?? [
            'reaction_counts' => array_fill_keys(array_keys($this->getDefinitions()), 0),
            'current_reaction' => null,
            'reactions_total' => 0,
        ];
    }

    /**
     * @param int[] $targetIds
     *
     * @return array<int, array<int, array{user_id: int, username: string, photo_path: string, reaction_type: string}>>
     */
    public function buildReactorsMap(string $targetType, array $targetIds, int $limitPerTarget = 8): array
    {
        $targetIds = array_values(array_unique(array_filter(array_map('intval', $targetIds), static fn (int $id): bool => $id > 0)));
        if ($targetIds === [] || !Reaction::isSupportedTarget($targetType)) {
            return [];
        }

        return $this->reactionRepository->fetchReactors($targetType, $targetIds, $limitPerTarget);
    }

    /**
     * @param int[] $targetIds
     */
    public function deleteTargets(string $targetType, array $targetIds): void
    {
        $this->reactionRepository->deleteByTargets($targetType, $targetIds);
    }
}
