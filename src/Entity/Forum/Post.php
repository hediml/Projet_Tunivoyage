<?php

namespace App\Entity\Forum;

<<<<<<< HEAD
use App\Entity\Utilisateur\User;
=======
use App\Entity\User;
>>>>>>> origin/HEDI_WEB1
use App\Repository\Forum\PostRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: PostRepository::class)]
#[ORM\Table(name: 'posts')]
#[ORM\HasLifecycleCallbacks]
class Post
{
    public const SENTIMENT_POSITIVE = 'positive';
    public const SENTIMENT_NEGATIVE = 'negative';
    public const SENTIMENT_NEUTRAL = 'neutral';

    public const SENTIMENTS = [
        self::SENTIMENT_NEUTRAL,
        self::SENTIMENT_POSITIVE,
        self::SENTIMENT_NEGATIVE,
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'post_id')]
    private ?int $id = null;

    #[ORM\Column(length: 500)]
    #[Assert\NotBlank(message: 'Le contenu ne peut pas etre vide.')]
    #[Assert\Length(
        min: 5,
        max: 500,
        minMessage: 'Le contenu doit contenir au moins 5 caracteres.',
        maxMessage: 'Le contenu ne doit pas depasser 500 caracteres.'
    )]
    private string $content = '';

    #[ORM\Column(name: 'created_at', type: 'datetime', nullable: true)]
    private ?\DateTimeInterface $createdAt = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'user_id', referencedColumnName: 'id_user', nullable: true, onDelete: 'SET NULL')]
    private ?User $user = null;

    #[ORM\Column(name: 'image_path', length: 255, nullable: true)]
    private ?string $imagePath = null;

    #[ORM\Column(name: 'detected_landmark', length: 255, nullable: true)]
    private ?string $detectedLandmark = null;

    #[ORM\Column(name: 'landmark_latitude', type: 'float', nullable: true)]
    private ?float $landmarkLatitude = null;

    #[ORM\Column(name: 'landmark_longitude', type: 'float', nullable: true)]
    private ?float $landmarkLongitude = null;

    #[ORM\Column(name: 'detected_location', length: 255, nullable: true)]
    private ?string $detectedLocation = null;

    #[ORM\Column(name: 'emotion_type', length: 20, nullable: true)]
    private ?string $emotionType = null;

    #[ORM\Column(name: 'emotion_label', length: 20, nullable: true)]
    private ?string $emotionLabel = null;

    #[ORM\Column(name: 'emotion_emoji', length: 10, nullable: true)]
    private ?string $emotionEmoji = null;

    #[ORM\Column(length: 50, options: ['default' => self::SENTIMENT_NEUTRAL])]
    #[Assert\Choice(choices: self::SENTIMENTS, message: 'Le sentiment selectionne est invalide.')]
    private string $sentiment = self::SENTIMENT_NEUTRAL;

    /**
     * @var Collection<int, Comment>
     */
    #[ORM\OneToMany(mappedBy: 'post', targetEntity: Comment::class)]
    #[ORM\OrderBy(['createdAt' => 'ASC', 'id' => 'ASC'])]
    private Collection $comments;

    public function __construct()
    {
        $this->comments = new ArrayCollection();
<<<<<<< HEAD
        $this->ratings = new ArrayCollection();
=======
>>>>>>> origin/HEDI_WEB1
    }

    #[ORM\PrePersist]
    public function initializeCreatedAt(): void
    {
        if (!$this->createdAt instanceof \DateTimeInterface) {
            $this->createdAt = new \DateTime();
        }
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getContent(): string
    {
        return $this->content;
    }

<<<<<<< HEAD
    public function setContent(?string $content): self
    {
        $this->content = trim(strip_tags((string) $content));
=======
    public function setContent(string $content): self
    {
        $this->content = trim(strip_tags($content));
>>>>>>> origin/HEDI_WEB1

        return $this;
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

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): self
    {
        $this->user = $user;

        return $this;
    }

    public function getImagePath(): ?string
    {
        return $this->imagePath;
    }

    public function setImagePath(?string $imagePath): self
    {
        $this->imagePath = $imagePath ? trim($imagePath) : null;

        return $this;
    }

    public function getDetectedLandmark(): ?string
    {
        return $this->detectedLandmark;
    }

    public function setDetectedLandmark(?string $detectedLandmark): self
    {
        $this->detectedLandmark = $detectedLandmark ? trim($detectedLandmark) : null;

        return $this;
    }

    public function getLandmarkLatitude(): ?float
    {
        return $this->landmarkLatitude;
    }

    public function setLandmarkLatitude(?float $landmarkLatitude): self
    {
        $this->landmarkLatitude = $landmarkLatitude;

        return $this;
    }

    public function getLandmarkLongitude(): ?float
    {
        return $this->landmarkLongitude;
    }

    public function setLandmarkLongitude(?float $landmarkLongitude): self
    {
        $this->landmarkLongitude = $landmarkLongitude;

        return $this;
    }

    public function getDetectedLocation(): ?string
    {
        return $this->detectedLocation;
    }

    public function setDetectedLocation(?string $detectedLocation): self
    {
        $this->detectedLocation = $detectedLocation ? trim($detectedLocation) : null;

        return $this;
    }

    public function getEmotionType(): ?string
    {
        return $this->emotionType;
    }

    public function setEmotionType(?string $emotionType): self
    {
        $this->emotionType = $emotionType ? trim($emotionType) : null;

        return $this;
    }

    public function getEmotionLabel(): ?string
    {
        return $this->emotionLabel;
    }

    public function setEmotionLabel(?string $emotionLabel): self
    {
        $this->emotionLabel = $emotionLabel ? trim($emotionLabel) : null;

        return $this;
    }

    public function getEmotionEmoji(): ?string
    {
        return $this->emotionEmoji;
    }

    public function setEmotionEmoji(?string $emotionEmoji): self
    {
        $this->emotionEmoji = $emotionEmoji ? trim($emotionEmoji) : null;

        return $this;
    }

    public function getSentiment(): string
    {
        return $this->sentiment;
    }

    public function setSentiment(?string $sentiment): self
    {
        $value = strtolower(trim((string) $sentiment));
        $this->sentiment = in_array($value, self::SENTIMENTS, true) ? $value : self::SENTIMENT_NEUTRAL;

        return $this;
    }

    public function getSentimentLabel(): string
    {
        return match ($this->sentiment) {
            self::SENTIMENT_POSITIVE => 'Heureux 😊',
            self::SENTIMENT_NEGATIVE => 'Triste 😢',
            default => 'Neutre 😐',
        };
    }

    /**
     * @return Collection<int, Comment>
     */
    public function getComments(): Collection
    {
        return $this->comments;
    }
<<<<<<< HEAD


    /**
     * @var Collection<int, Rating>
     */
    #[ORM\OneToMany(mappedBy: 'post', targetEntity: Rating::class, orphanRemoval: true)]
    private Collection $ratings;


// Ajoutez ces méthodes:
    public function getRatings(): Collection { return $this->ratings; }

    public function getAverageRating(): float
    {
        $count = $this->ratings->count();
        if ($count === 0) return 0;

        $sum = array_sum(array_map(fn($r) => $r->getValue(), $this->ratings->toArray()));
        return round($sum / $count, 1);
    }

    public function getUserRating(User $user): ?Rating
    {
        foreach ($this->ratings as $rating) {
            if ($rating->getUser()->getId() === $user->getId()) {
                return $rating;
            }
        }
        return null;
    }
=======
>>>>>>> origin/HEDI_WEB1
}
