<?php

namespace App\Entity\Forum;

<<<<<<< HEAD
use App\Entity\Utilisateur\User;
=======
use App\Entity\User;
>>>>>>> origin/HEDI_WEB1
use App\Repository\Forum\ReactionRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ReactionRepository::class)]
#[ORM\Table(
    name: 'likes',
    uniqueConstraints: [
        new ORM\UniqueConstraint(name: 'unique_user_reaction', columns: ['user_id', 'target_type', 'target_id']),
    ]
)]
#[ORM\HasLifecycleCallbacks]
class Reaction
{
    public const TARGET_POST = 'post';
    public const TARGET_COMMENT = 'comment';
    public const TARGET_MESSAGE = 'message';

    public const REACTION_LIKE = 'like';
    public const REACTION_LOVE = 'love';
    public const REACTION_HAHA = 'haha';
    public const REACTION_GRR = 'grr';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(name: 'created_at', type: 'datetime', nullable: true)]
    private ?\DateTimeInterface $createdAt = null;

    #[ORM\Column(name: 'reaction_type', length: 20, options: ['default' => self::REACTION_LIKE])]
    private string $reactionType = self::REACTION_LIKE;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'user_id', referencedColumnName: 'id_user', nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\Column(name: 'target_type', length: 20)]
    private string $targetType = '';

    #[ORM\Column(name: 'target_id')]
    private int $targetId = 0;

    #[ORM\PrePersist]
    #[ORM\PreUpdate]
    public function touch(): void
    {
        $this->createdAt = new \DateTime();
    }

    public static function getDefinitions(): array
    {
        return [
            self::REACTION_LIKE => ['label' => 'Like', 'emoji' => '👍'],
            self::REACTION_LOVE => ['label' => 'Love', 'emoji' => '❤️'],
            self::REACTION_HAHA => ['label' => 'Haha', 'emoji' => '😂'],
            self::REACTION_GRR => ['label' => 'Grr', 'emoji' => '😤'],
        ];
    }

    public static function normalizeReaction(string $reaction): ?string
    {
        $value = strtolower(trim($reaction));

        return match ($value) {
            self::REACTION_LIKE => self::REACTION_LIKE,
            self::REACTION_LOVE => self::REACTION_LOVE,
            self::REACTION_HAHA => self::REACTION_HAHA,
            self::REACTION_GRR, 'angry' => self::REACTION_GRR,
            default => null,
        };
    }

    public static function isSupportedTarget(string $targetType): bool
    {
        return in_array($targetType, [
            self::TARGET_POST,
            self::TARGET_COMMENT,
            self::TARGET_MESSAGE,
        ], true);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCreatedAt(): ?\DateTimeInterface
    {
        return $this->createdAt;
    }

    public function setCreatedAt(?\DateTimeInterface $createdAt): self
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getReactionType(): string
    {
        return $this->reactionType;
    }

    public function setReactionType(string $reactionType): self
    {
        $normalized = self::normalizeReaction($reactionType);
        $this->reactionType = $normalized ?? self::REACTION_LIKE;

        return $this;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): self
    {
        $this->user = $user;

        return $this;
    }

    public function getTargetType(): string
    {
        return $this->targetType;
    }

    public function setTargetType(string $targetType): self
    {
        $this->targetType = strtolower(trim($targetType));

        return $this;
    }

    public function getTargetId(): int
    {
        return $this->targetId;
    }

    public function setTargetId(int $targetId): self
    {
        $this->targetId = max(0, $targetId);

        return $this;
    }
}
