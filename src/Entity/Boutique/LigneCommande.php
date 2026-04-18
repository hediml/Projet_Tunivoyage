<?php

namespace App\Entity\Boutique;

use App\Repository\Boutique\LigneCommandeRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: LigneCommandeRepository::class)]
#[ORM\Table(name: 'ligne_commande')]
class LigneCommande
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'idLigne')]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'lignes')]
    #[ORM\JoinColumn(name: 'idCommande', referencedColumnName: 'idCommande', nullable: false)]
<<<<<<< HEAD
=======
    #[Assert\NotNull(message: 'La commande est obligatoire.')]
>>>>>>> origin/HEDI_WEB1
    private ?Commande $commande = null;

    #[ORM\ManyToOne(inversedBy: 'lignesCommande')]
    #[ORM\JoinColumn(name: 'idMateriel', referencedColumnName: 'idMateriel', nullable: false)]
<<<<<<< HEAD
=======
    #[Assert\NotNull(message: 'Le materiel est obligatoire.')]
>>>>>>> origin/HEDI_WEB1
    private ?Materiel $materiel = null;

    #[ORM\Column]
    #[Assert\NotNull(message: 'La quantite est obligatoire.')]
    #[Assert\Positive(message: 'La quantite doit etre superieure a zero.')]
    private ?int $quantite = 1;

    #[ORM\Column(name: 'prixUnitaire', type: 'float')]
    private ?float $prixUnitaire = 0.0;

    #[ORM\Column(name: 'sousTotal', type: 'float')]
    private ?float $sousTotal = 0.0;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCommande(): ?Commande
    {
        return $this->commande;
    }

    public function setCommande(?Commande $commande): static
    {
        $this->commande = $commande;

        return $this;
    }

    public function getMateriel(): ?Materiel
    {
        return $this->materiel;
    }

    public function setMateriel(?Materiel $materiel): static
    {
        $this->materiel = $materiel;

        return $this;
    }

    public function getQuantite(): ?int
    {
        return $this->quantite;
    }

    public function setQuantite(int $quantite): static
    {
        $this->quantite = $quantite;
        $this->syncSousTotal();

        return $this;
    }

    public function getPrixUnitaire(): ?float
    {
        return $this->prixUnitaire;
    }

    public function setPrixUnitaire(float $prixUnitaire): static
    {
        $this->prixUnitaire = $prixUnitaire;
        $this->syncSousTotal();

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

    public function syncSousTotal(): void
    {
        $this->sousTotal = round(((float) $this->prixUnitaire) * ((int) $this->quantite), 2);
    }
}
