<?php

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'reservation')]
class Reservation
{
    #[ORM\Id]
    #[ORM\Column(type: 'integer', nullable: false)]
    private int $id;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $destination_id = null;

    #[ORM\Column(type: 'string', nullable: true, length: 50)]
    private ?string $terrain = null;

    #[ORM\Column(type: 'string', nullable: true, length: 50)]
    private ?string $difficulte = null;

    #[ORM\Column(type: 'date', nullable: true)]
    private ?\DateTime $date_reservation = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $participants = null;

    #[ORM\Column(type: 'string', nullable: true, length: 100)]
    private ?string $nom = null;

    #[ORM\Column(type: 'string', nullable: true, length: 100)]
    private ?string $email = null;

    #[ORM\Column(type: 'string', nullable: true, length: 20)]
    private ?string $telephone = null;

    #[ORM\Column(type: 'string', nullable: true, length: 20)]
    private ?string $statut = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $user_id = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(int $id): self
    {
        $this->id = $id;
        return $this;
    }

    public function getDestinationId(): ?int
    {
        return $this->destination_id;
    }

    public function setDestinationId(?int $destination_id): static
    {
        $this->destination_id = $destination_id;

        return $this;
    }

    public function getTerrain(): ?string
    {
        return $this->terrain;
    }

    public function setTerrain(?string $terrain): static
    {
        $this->terrain = $terrain;

        return $this;
    }

    public function getDifficulte(): ?string
    {
        return $this->difficulte;
    }

    public function setDifficulte(?string $difficulte): static
    {
        $this->difficulte = $difficulte;

        return $this;
    }

    public function getDateReservation(): ?\DateTime
    {
        return $this->date_reservation;
    }

    public function setDateReservation(?\DateTime $date_reservation): static
    {
        $this->date_reservation = $date_reservation;

        return $this;
    }

    public function getParticipants(): ?int
    {
        return $this->participants;
    }

    public function setParticipants(?int $participants): static
    {
        $this->participants = $participants;

        return $this;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(?string $nom): static
    {
        $this->nom = $nom;

        return $this;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(?string $email): static
    {
        $this->email = $email;

        return $this;
    }

    public function getTelephone(): ?string
    {
        return $this->telephone;
    }

    public function setTelephone(?string $telephone): static
    {
        $this->telephone = $telephone;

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

    public function getUserId(): ?int
    {
        return $this->user_id;
    }

    public function setUserId(?int $user_id): static
    {
        $this->user_id = $user_id;

        return $this;
    }

}
