<?php

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'ligne_commande')]
class LigneCommande
{
    #[ORM\Id]
    #[ORM\Column(type: 'integer', nullable: false)]
    private int $idLigne;

    #[ORM\Column(type: 'integer', nullable: false)]
    private int $idCommande;

    #[ORM\Column(type: 'integer', nullable: false)]
    private int $idMateriel;

    #[ORM\Column(type: 'integer', nullable: false)]
    private int $quantite;

    #[ORM\Column(type: 'smallfloat', nullable: false)]
    private string $prixUnitaire;

    #[ORM\Column(type: 'smallfloat', nullable: false)]
    private string $sousTotal;

    public function getIdLigne(): ?int
    {
        return $this->idLigne;
    }

    public function setIdLigne(int $idLigne): self
    {
        $this->idLigne = $idLigne;
        return $this;
    }

    public function getIdCommande(): ?int
    {
        return $this->idCommande;
    }

    public function setIdCommande(int $idCommande): static
    {
        $this->idCommande = $idCommande;

        return $this;
    }

    public function getIdMateriel(): ?int
    {
        return $this->idMateriel;
    }

    public function setIdMateriel(int $idMateriel): static
    {
        $this->idMateriel = $idMateriel;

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

    public function getPrixUnitaire(): ?float
    {
        return $this->prixUnitaire;
    }

    public function setPrixUnitaire(float $prixUnitaire): static
    {
        $this->prixUnitaire = $prixUnitaire;

        return $this;
    }

    public function getSousTotal(): ?float
    {
        return $this->sousTotal;
    }

    public function setSousTotal(float $sousTotal): static
    {
        $this->sousTotal = $sousTotal;

        return $this;
    }

}
