<?php

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'messenger_messages')]
class MessengerMessages
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'bigint', nullable: false)]
    private int $id;

    #[ORM\Column(type: 'text', nullable: false)]
    private string $body;

    #[ORM\Column(type: 'text', nullable: false)]
    private string $headers;

    #[ORM\Column(type: 'string', nullable: false, length: 190)]
    private string $queue_name;

    #[ORM\Column(type: 'datetime', nullable: false)]
    private \DateTime $created_at;

    #[ORM\Column(type: 'datetime', nullable: false)]
    private \DateTime $available_at;

    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?\DateTime $delivered_at = null;

    public function getId(): ?string
    {
        return $this->id;
    }

    public function setId(int $id): self
    {
        $this->id = $id;
        return $this;
    }

    public function getBody(): ?string
    {
        return $this->body;
    }

    public function setBody(string $body): static
    {
        $this->body = $body;

        return $this;
    }

    public function getHeaders(): ?string
    {
        return $this->headers;
    }

    public function setHeaders(string $headers): static
    {
        $this->headers = $headers;

        return $this;
    }

    public function getQueueName(): ?string
    {
        return $this->queue_name;
    }

    public function setQueueName(string $queue_name): static
    {
        $this->queue_name = $queue_name;

        return $this;
    }

    public function getCreatedAt(): ?\DateTime
    {
        return $this->created_at;
    }

    public function setCreatedAt(\DateTime $created_at): static
    {
        $this->created_at = $created_at;

        return $this;
    }

    public function getAvailableAt(): ?\DateTime
    {
        return $this->available_at;
    }

    public function setAvailableAt(\DateTime $available_at): static
    {
        $this->available_at = $available_at;

        return $this;
    }

    public function getDeliveredAt(): ?\DateTime
    {
        return $this->delivered_at;
    }

    public function setDeliveredAt(?\DateTime $delivered_at): static
    {
        $this->delivered_at = $delivered_at;

        return $this;
    }

}
