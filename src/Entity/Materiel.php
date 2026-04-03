<?php

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'materiel')]
class Materiel
{
    #[ORM\Id]
    #[ORM\Column(type: 'integer', nullable: false)]
    private int $idMateriel;

    #[ORM\Column(type: 'string', nullable: false, length: 100)]
    private string $nom;

    #[ORM\Column(type: 'string', nullable: false, length: 100)]
    private string $description;

    #[ORM\Column(type: 'smallfloat', nullable: false)]
    private string $prix;

    #[ORM\Column(type: 'string', nullable: false, length: 200)]
    private string $image;

    #[ORM\Column(type: 'integer', nullable: false)]
    private int $quantite;

    #[ORM\Column(type: 'integer', nullable: false)]
    private int $idCategorie;

    #[ORM\Column(type: 'integer', nullable: false)]
    private int $idUser;

    public function getIdMateriel(): ?int
    {
        return $this->idMateriel;
    }

    public function setIdMateriel(int $idMateriel): self
    {
        $this->idMateriel = $idMateriel;
        return $this;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(string $nom): static
    {
        $this->nom = $nom;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getPrix(): ?float
    {
        return $this->prix;
    }

    public function setPrix(float $prix): static
    {
        $this->prix = $prix;

        return $this;
    }

    public function getImage(): ?string
    {
        return $this->image;
    }

    public function setImage(string $image): static
    {
        $this->image = $image;

        return $this;
    }

    public function getQuantite(): ?int
    {
        return $this->quantite;
    }

    public function setQuantite(int $quantite): static
    {
        $this->quantite = $quantite;

        return $this;
    }

    public function getIdCategorie(): ?int
    {
        return $this->idCategorie;
    }

    public function setIdCategorie(int $idCategorie): static
    {
        $this->idCategorie = $idCategorie;

        return $this;
    }

    public function getIdUser(): ?int
    {
        return $this->idUser;
    }

    public function setIdUser(int $idUser): static
    {
        $this->idUser = $idUser;

        return $this;
    }

}
