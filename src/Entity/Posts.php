<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'posts')]
class Posts
{
    #[ORM\Id]
    #[ORM\Column(type: 'integer', nullable: false)]
    private int $post_id;

    #[ORM\Column(type: 'string', nullable: false, length: 500)]
    private string $content;

    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?\DateTime $created_at = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $user_id = null;

    #[ORM\Column(type: 'string', nullable: true, length: 255)]
    private ?string $image_path = null;

    #[ORM\Column(type: 'string', nullable: true, length: 255)]
    private ?string $detected_landmark = null;

    #[ORM\Column(type: 'float', nullable: true)]
    private ?float $landmark_latitude = null;

    #[ORM\Column(type: 'float', nullable: true)]
    private ?float $landmark_longitude = null;

    #[ORM\Column(type: 'string', nullable: true, length: 255)]
    private ?string $detected_location = null;

    #[ORM\Column(type: 'string', nullable: true, length: 20)]
    private ?string $emotion_type = null;

    #[ORM\Column(type: 'string', nullable: true, length: 20)]
    private ?string $emotion_label = null;

    #[ORM\Column(type: 'string', nullable: true, length: 10)]
    private ?string $emotion_emoji = null;

    #[ORM\Column(type: 'string', nullable: true, length: 50)]
    private ?string $sentiment = null;

    public function getPostId(): ?int
    {
        return $this->post_id;
    }

    public function setPostId(int $post_id): self
    {
        $this->post_id = $post_id;
        return $this;
    }

    public function getContent(): ?string
    {
        return $this->content;
    }

    public function setContent(string $content): static
    {
        $this->content = $content;

        return $this;
    }

    public function getCreatedAt(): ?\DateTime
    {
        return $this->created_at;
    }

    public function setCreatedAt(?\DateTime $created_at): static
    {
        $this->created_at = $created_at;

        return $this;
    }

    public function getUserId(): ?int
    {
        return $this->user_id;
    }

    public function setUserId(?int $user_id): static
    {
        $this->user_id = $user_id;

        return $this;
    }

    public function getImagePath(): ?string
    {
        return $this->image_path;
    }

    public function setImagePath(?string $image_path): static
    {
        $this->image_path = $image_path;

        return $this;
    }

    public function getDetectedLandmark(): ?string
    {
        return $this->detected_landmark;
    }

    public function setDetectedLandmark(?string $detected_landmark): static
    {
        $this->detected_landmark = $detected_landmark;

        return $this;
    }

    public function getLandmarkLatitude(): ?float
    {
        return $this->landmark_latitude;
    }

    public function setLandmarkLatitude(?float $landmark_latitude): static
    {
        $this->landmark_latitude = $landmark_latitude;

        return $this;
    }

    public function getLandmarkLongitude(): ?float
    {
        return $this->landmark_longitude;
    }

    public function setLandmarkLongitude(?float $landmark_longitude): static
    {
        $this->landmark_longitude = $landmark_longitude;

        return $this;
    }

    public function getDetectedLocation(): ?string
    {
        return $this->detected_location;
    }

    public function setDetectedLocation(?string $detected_location): static
    {
        $this->detected_location = $detected_location;

        return $this;
    }

    public function getEmotionType(): ?string
    {
        return $this->emotion_type;
    }

    public function setEmotionType(?string $emotion_type): static
    {
        $this->emotion_type = $emotion_type;

        return $this;
    }

    public function getEmotionLabel(): ?string
    {
        return $this->emotion_label;
    }

    public function setEmotionLabel(?string $emotion_label): static
    {
        $this->emotion_label = $emotion_label;

        return $this;
    }

    public function getEmotionEmoji(): ?string
    {
        return $this->emotion_emoji;
    }

    public function setEmotionEmoji(?string $emotion_emoji): static
    {
        $this->emotion_emoji = $emotion_emoji;

        return $this;
    }

    public function getSentiment(): ?string
    {
        return $this->sentiment;
    }

    public function setSentiment(?string $sentiment): static
    {
        $this->sentiment = $sentiment;

        return $this;
    }

}
