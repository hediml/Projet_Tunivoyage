<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'likes')]
class Likes
{
    #[ORM\Id]
    #[ORM\Column(type: 'integer', nullable: false)]
    private int $id_likes;

    #[ORM\Column(type: 'integer', nullable: false)]
    private int $post_id;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $message_id = null;

    #[ORM\Column(type: 'integer', nullable: false)]
    private int $user_id;

    #[ORM\Column(type: 'string', nullable: true, length: 20)]
    private ?string $type = null;

    public function getIdLikes(): ?int
    {
        return $this->id_likes;
    }

    public function setIdLikes(int $id_likes): self
    {
        $this->id_likes = $id_likes;
        return $this;
    }

    public function getPostId(): ?int
    {
        return $this->post_id;
    }

    public function setPostId(int $post_id): static
    {
        $this->post_id = $post_id;

        return $this;
    }

    public function getMessageId(): ?int
    {
        return $this->message_id;
    }

    public function setMessageId(?int $message_id): static
    {
        $this->message_id = $message_id;

        return $this;
    }

    public function getUserId(): ?int
    {
        return $this->user_id;
    }

    public function setUserId(int $user_id): static
    {
        $this->user_id = $user_id;

        return $this;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(?string $type): static
    {
        $this->type = $type;

        return $this;
    }

}
