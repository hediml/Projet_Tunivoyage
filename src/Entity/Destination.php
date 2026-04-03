<?php

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'destination')]
class Destination
{
    #[ORM\Id]
    #[ORM\Column(type: 'integer', nullable: false)]
    private int $id;

    #[ORM\Column(type: 'string', nullable: true, length: 100)]
    private ?string $nom = null;

    #[ORM\Column(type: 'string', nullable: true, length: 100)]
    private ?string $region = null;

    #[ORM\Column(type: 'text', nullable: true, length: 65535)]
    private ?string $description = null;

    #[ORM\Column(type: 'string', nullable: true, length: 50)]
    private ?string $duree = null;

    #[ORM\Column(type: 'string', nullable: true, length: 50)]
    private ?string $difficulte = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $type_destination_id = null;

    #[ORM\Column(type: 'string', nullable: true, length: 50)]
    private ?string $ville = null;

    #[ORM\Column(type: 'string', nullable: true, length: 100)]
    private ?string $adresse = null;

    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?\DateTime $date_voyage = null;

    #[ORM\Column(type: 'string', nullable: true, length: 50)]
    private ?string $statut = null;

    #[ORM\Column(type: 'string', nullable: true, length: 255)]
    private ?string $image = null;

    #[ORM\Column(type: 'decimal', nullable: true)]
    private ?string $note = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(int $id): self
    {
        $this->id = $id;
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

    public function getRegion(): ?string
    {
        return $this->region;
    }

    public function setRegion(?string $region): static
    {
        $this->region = $region;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getDuree(): ?string
    {
        return $this->duree;
    }

    public function setDuree(?string $duree): static
    {
        $this->duree = $duree;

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

    public function getTypeDestinationId(): ?int
    {
        return $this->type_destination_id;
    }

    public function setTypeDestinationId(?int $type_destination_id): static
    {
        $this->type_destination_id = $type_destination_id;

        return $this;
    }

    public function getVille(): ?string
    {
        return $this->ville;
    }

    public function setVille(?string $ville): static
    {
        $this->ville = $ville;

        return $this;
    }

    public function getAdresse(): ?string
    {
        return $this->adresse;
    }

    public function setAdresse(?string $adresse): static
    {
        $this->adresse = $adresse;

        return $this;
    }

    public function getDateVoyage(): ?\DateTime
    {
        return $this->date_voyage;
    }

    public function setDateVoyage(?\DateTime $date_voyage): static
    {
        $this->date_voyage = $date_voyage;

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

    public function getImage(): ?string
    {
        return $this->image;
    }

    public function setImage(?string $image): static
    {
        $this->image = $image;

        return $this;
    }

    public function getNote(): ?string
    {
        return $this->note;
    }

    public function setNote(?string $note): static
    {
        $this->note = $note;

        return $this;
    }

}
