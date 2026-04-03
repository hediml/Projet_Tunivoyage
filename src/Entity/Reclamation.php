<?php

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'reclamation')]
class Reclamation
{
    #[ORM\Id]
    #[ORM\Column(type: 'integer', nullable: false)]
    private int $id;

    #[ORM\Column(type: 'string', nullable: false, length: 50)]
    private string $type;

    #[ORM\Column(type: 'text', nullable: false, length: 65535)]
    private string $message;

    #[ORM\Column(type: 'string', nullable: false, length: 100)]
    private string $nom_client;

    #[ORM\Column(type: 'string', nullable: false, length: 150)]
    private string $email_client;

    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?\DateTime $date_envoi = null;

    #[ORM\Column(type: 'string', nullable: true, length: 20)]
    private ?string $statut = null;

    #[ORM\Column(type: 'text', nullable: true, length: 65535)]
    private ?string $reponse_admin = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $user_id = null;

    #[ORM\Column(type: 'string', nullable: true, length: 255)]
    private ?string $piece_jointe = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(int $id): self
    {
        $this->id = $id;
        return $this;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(string $type): static
    {
        $this->type = $type;

        return $this;
    }

    public function getMessage(): ?string
    {
        return $this->message;
    }

    public function setMessage(string $message): static
    {
        $this->message = $message;

        return $this;
    }

    public function getNomClient(): ?string
    {
        return $this->nom_client;
    }

    public function setNomClient(string $nom_client): static
    {
        $this->nom_client = $nom_client;

        return $this;
    }

    public function getEmailClient(): ?string
    {
        return $this->email_client;
    }

    public function setEmailClient(string $email_client): static
    {
        $this->email_client = $email_client;

        return $this;
    }

    public function getDateEnvoi(): ?\DateTime
    {
        return $this->date_envoi;
    }

    public function setDateEnvoi(?\DateTime $date_envoi): static
    {
        $this->date_envoi = $date_envoi;

        return $this;
    }

    public function getStatut(): ?string
    {
        return $this->statut;
    }

    public function setStatut(?string $statut): static
    {
        $this->statut = $statut;

        return $this;
    }

    public function getReponseAdmin(): ?string
    {
        return $this->reponse_admin;
    }

    public function setReponseAdmin(?string $reponse_admin): static
    {
        $this->reponse_admin = $reponse_admin;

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

    public function getPieceJointe(): ?string
    {
        return $this->piece_jointe;
    }

    public function setPieceJointe(?string $piece_jointe): static
    {
        $this->piece_jointe = $piece_jointe;

        return $this;
    }

}
