<?php

namespace App\Entity\Messages;

use App\Entity\Forum\Post;
<<<<<<< HEAD
use App\Entity\Utilisateur\User;
=======
use App\Entity\User;
>>>>>>> origin/HEDI_WEB1
use App\Repository\Messages\MessageRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: MessageRepository::class)]
#[ORM\Table(name: 'messages')]
#[ORM\HasLifecycleCallbacks]
class Message
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id_message')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'sender_id', referencedColumnName: 'id_user', nullable: false, onDelete: 'CASCADE')]
    private ?User $sender = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'receiver_id', referencedColumnName: 'id_user', nullable: false, onDelete: 'CASCADE')]
    private ?User $receiver = null;

    #[ORM\Column(type: 'text')]
    private string $content = '';

    #[ORM\Column(name: 'created_at', type: 'datetime', nullable: true)]
    private ?\DateTimeInterface $createdAt = null;

    #[ORM\Column(name: 'is_read', type: 'boolean', nullable: true, options: ['default' => false])]
    private bool $isRead = false;

    #[ORM\Column(name: 'emotion_tag', length: 50, nullable: true)]
    private ?string $emotionTag = null;

    #[ORM\Column(name: 'file_path', length: 500, nullable: true)]
    private ?string $filePath = null;

    #[ORM\Column(name: 'file_type', length: 191, nullable: true)]
    private ?string $fileType = null;

    #[ORM\Column(name: 'likes_count', nullable: true)]
    private ?int $likesCount = 0;

    #[ORM\Column(name: 'liked_by_user_ids', type: 'text', nullable: true)]
    private ?string $likedByUserIds = null;

    #[ORM\Column(name: 'file_name', length: 255, nullable: true)]
    private ?string $fileName = null;

    #[ORM\ManyToOne(targetEntity: Post::class)]
    #[ORM\JoinColumn(name: 'shared_post_id', referencedColumnName: 'post_id', nullable: true)]
    private ?Post $sharedPost = null;

<<<<<<< HEAD
    #[ORM\Column(name: 'metadata', type: 'json', nullable: true)]
    private ?array $metadata = null;

=======
>>>>>>> origin/HEDI_WEB1
    #[ORM\PrePersist]
    public function initializeCreatedAt(): void
    {
        if (!$this->createdAt instanceof \DateTimeInterface) {
            $this->createdAt = new \DateTime();
        }
    }

<<<<<<< HEAD
    public function getId(): ?int { return $this->id; }
    public function getSender(): ?User { return $this->sender; }
    public function setSender(?User $sender): self { $this->sender = $sender; return $this; }
    public function getReceiver(): ?User { return $this->receiver; }
    public function setReceiver(?User $receiver): self { $this->receiver = $receiver; return $this; }
    public function getContent(): string { return $this->content; }
    public function setContent(string $content): self { $this->content = trim(strip_tags($content)); return $this; }
    public function getCreatedAt(): ?\DateTimeInterface { return $this->createdAt; }
    public function setCreatedAt(?\DateTimeInterface $createdAt): self { $this->createdAt = $createdAt; return $this; }
    public function isRead(): bool { return $this->isRead; }
    public function setIsRead(bool $isRead): self { $this->isRead = $isRead; return $this; }
    public function getEmotionTag(): ?string { return $this->emotionTag; }
    public function setEmotionTag(?string $emotionTag): self { $this->emotionTag = $emotionTag ? trim($emotionTag) : null; return $this; }
    public function getFilePath(): ?string { return $this->filePath; }
    public function setFilePath(?string $filePath): self { $this->filePath = $filePath ? trim($filePath) : null; return $this; }
    public function getFileType(): ?string { return $this->fileType; }
    public function setFileType(?string $fileType): self { $this->fileType = $fileType ? trim($fileType) : null; return $this; }
    public function getLikesCount(): ?int { return $this->likesCount; }
    public function setLikesCount(?int $likesCount): self { $this->likesCount = $likesCount; return $this; }
    public function getLikedByUserIds(): ?string { return $this->likedByUserIds; }
    public function setLikedByUserIds(?string $likedByUserIds): self { $this->likedByUserIds = $likedByUserIds ? trim($likedByUserIds) : null; return $this; }
    public function getFileName(): ?string { return $this->fileName; }
    public function setFileName(?string $fileName): self { $this->fileName = $fileName ? trim($fileName) : null; return $this; }
    public function getSharedPost(): ?Post { return $this->sharedPost; }
    public function setSharedPost(?Post $sharedPost): self { $this->sharedPost = $sharedPost; return $this; }

    public function getMetadata(): ?array { return $this->metadata; }
    public function setMetadata(?array $metadata): self { $this->metadata = $metadata; return $this; }

    public function isVoiceMessage(): bool { return $this->metadata['is_voice'] ?? false; }
    public function getVoiceDuration(): ?int { return $this->metadata['voice_duration'] ?? null; }
=======
    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSender(): ?User
    {
        return $this->sender;
    }

    public function setSender(?User $sender): self
    {
        $this->sender = $sender;

        return $this;
    }

    public function getReceiver(): ?User
    {
        return $this->receiver;
    }

    public function setReceiver(?User $receiver): self
    {
        $this->receiver = $receiver;

        return $this;
    }

    public function getContent(): string
    {
        return $this->content;
    }

    public function setContent(string $content): self
    {
        $this->content = trim(strip_tags($content));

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

    public function isRead(): bool
    {
        return $this->isRead;
    }

    public function setIsRead(bool $isRead): self
    {
        $this->isRead = $isRead;

        return $this;
    }

    public function getEmotionTag(): ?string
    {
        return $this->emotionTag;
    }

    public function setEmotionTag(?string $emotionTag): self
    {
        $this->emotionTag = $emotionTag ? trim($emotionTag) : null;

        return $this;
    }

    public function getFilePath(): ?string
    {
        return $this->filePath;
    }

    public function setFilePath(?string $filePath): self
    {
        $this->filePath = $filePath ? trim($filePath) : null;

        return $this;
    }

    public function getFileType(): ?string
    {
        return $this->fileType;
    }

    public function setFileType(?string $fileType): self
    {
        $this->fileType = $fileType ? trim($fileType) : null;

        return $this;
    }

    public function getLikesCount(): ?int
    {
        return $this->likesCount;
    }

    public function setLikesCount(?int $likesCount): self
    {
        $this->likesCount = $likesCount;

        return $this;
    }

    public function getLikedByUserIds(): ?string
    {
        return $this->likedByUserIds;
    }

    public function setLikedByUserIds(?string $likedByUserIds): self
    {
        $this->likedByUserIds = $likedByUserIds ? trim($likedByUserIds) : null;

        return $this;
    }

    public function getFileName(): ?string
    {
        return $this->fileName;
    }

    public function setFileName(?string $fileName): self
    {
        $this->fileName = $fileName ? trim($fileName) : null;

        return $this;
    }

    public function getSharedPost(): ?Post
    {
        return $this->sharedPost;
    }

    public function setSharedPost(?Post $sharedPost): self
    {
        $this->sharedPost = $sharedPost;

        return $this;
    }
>>>>>>> origin/HEDI_WEB1
}
