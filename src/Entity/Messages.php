<?php

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'messages')]
class Messages
{
    #[ORM\Id]
    #[ORM\Column(type: 'integer', nullable: false)]
    private int $id_message;

    #[ORM\Column(type: 'integer', nullable: false)]
    private int $sender_id;

    #[ORM\Column(type: 'integer', nullable: false)]
    private int $receiver_id;

    #[ORM\Column(type: 'text', nullable: false, length: 65535)]
    private string $content;

    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?\DateTime $created_at = null;

    #[ORM\Column(type: 'boolean', nullable: true)]
    private ?bool $is_read = null;

    #[ORM\Column(type: 'string', nullable: true, length: 50)]
    private ?string $emotion_tag = null;

    #[ORM\Column(type: 'string', nullable: true, length: 500)]
    private ?string $file_path = null;

    #[ORM\Column(type: 'string', nullable: true, length: 50)]
    private ?string $file_type = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $likes_count = null;

    #[ORM\Column(type: 'text', nullable: true, length: 65535)]
    private ?string $liked_by_user_ids = null;

    #[ORM\Column(type: 'string', nullable: true, length: 255)]
    private ?string $file_name = null;

    public function getIdMessage(): ?int
    {
        return $this->id_message;
    }

    public function setIdMessage(int $id_message): self
    {
        $this->id_message = $id_message;
        return $this;
    }

    public function getSenderId(): ?int
    {
        return $this->sender_id;
    }

    public function setSenderId(int $sender_id): static
    {
        $this->sender_id = $sender_id;

        return $this;
    }

    public function getReceiverId(): ?int
    {
        return $this->receiver_id;
    }

    public function setReceiverId(int $receiver_id): static
    {
        $this->receiver_id = $receiver_id;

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

    public function getIsRead(): ?bool
    {
        return $this->is_read;
    }

    public function setIsRead(?bool $is_read): static
    {
        $this->is_read = $is_read;

        return $this;
    }

    public function getEmotionTag(): ?string
    {
        return $this->emotion_tag;
    }

    public function setEmotionTag(?string $emotion_tag): static
    {
        $this->emotion_tag = $emotion_tag;

        return $this;
    }

    public function getFilePath(): ?string
    {
        return $this->file_path;
    }

    public function setFilePath(?string $file_path): static
    {
        $this->file_path = $file_path;

        return $this;
    }

    public function getFileType(): ?string
    {
        return $this->file_type;
    }

    public function setFileType(?string $file_type): static
    {
        $this->file_type = $file_type;

        return $this;
    }

    public function getLikesCount(): ?int
    {
        return $this->likes_count;
    }

    public function setLikesCount(?int $likes_count): static
    {
        $this->likes_count = $likes_count;

        return $this;
    }

    public function getLikedByUserIds(): ?string
    {
        return $this->liked_by_user_ids;
    }

    public function setLikedByUserIds(?string $liked_by_user_ids): static
    {
        $this->liked_by_user_ids = $liked_by_user_ids;

        return $this;
    }

    public function getFileName(): ?string
    {
        return $this->file_name;
    }

    public function setFileName(?string $file_name): static
    {
        $this->file_name = $file_name;

        return $this;
    }

    public function isRead(): ?bool
    {
        return $this->is_read;
    }

}
