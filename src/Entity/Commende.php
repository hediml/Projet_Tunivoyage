<?php

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'commende')]
class Commende
{
    #[ORM\Id]
    #[ORM\Column(type: 'integer', nullable: false)]
    private int $IDCommende;

    #[ORM\Column(type: 'integer', nullable: false)]
    private int $IDmateriel;

    #[ORM\Column(type: 'smallfloat', nullable: false)]
    private string $prixTotale;

    #[ORM\Column(type: 'string', nullable: false, length: 200)]
    private string $nom;

    #[ORM\Column(type: 'string', nullable: false, length: 200)]
    private string $prenom;

    #[ORM\Column(type: 'string', nullable: false, length: 200)]
    private string $localisation;

    #[ORM\Column(type: 'integer', nullable: false)]
    private int $CIN;

    public function getIDCommende(): ?int
    {
        return $this->IDCommende;
    }

    public function setIDCommende(int $IDCommende): self
    {
        $this->IDCommende = $IDCommende;
        return $this;
    }

    public function getIDmateriel(): ?int
    {
        return $this->IDmateriel;
    }

    public function setIDmateriel(int $IDmateriel): static
    {
        $this->IDmateriel = $IDmateriel;

        return $this;
    }

    public function getPrixTotale(): ?float
    {
        return $this->prixTotale;
    }

    public function setPrixTotale(float $prixTotale): static
    {
        $this->prixTotale = $prixTotale;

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

    public function getPrenom(): ?string
    {
        return $this->prenom;
    }

    public function setPrenom(string $prenom): static
    {
        $this->prenom = $prenom;

        return $this;
    }

    public function getLocalisation(): ?string
    {
        return $this->localisation;
    }

    public function setLocalisation(string $localisation): static
    {
        $this->localisation = $localisation;

        return $this;
    }

    public function getCIN(): ?int
    {
        return $this->CIN;
    }

    public function setCIN(int $CIN): static
    {
        $this->CIN = $CIN;

        return $this;
    }

}
