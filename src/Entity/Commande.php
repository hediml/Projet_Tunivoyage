<?php

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'commande')]
class Commande
{
    #[ORM\Id]
    #[ORM\Column(type: 'integer', nullable: false)]
    private int $idCommande;

    #[ORM\Column(type: 'string', nullable: true, length: 50)]
    private ?string $reference = null;

    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?\DateTime $dateCommande = null;

    #[ORM\Column(type: 'string', nullable: true, length: 20)]
    private ?string $statut = null;

    #[ORM\Column(type: 'string', nullable: false, length: 200)]
    private string $nom;

    #[ORM\Column(type: 'string', nullable: false, length: 200)]
    private string $prenom;

    #[ORM\Column(type: 'integer', nullable: false)]
    private int $CIN;

    #[ORM\Column(type: 'string', nullable: false, length: 200)]
    private string $localisation;

    #[ORM\Column(type: 'string', nullable: true, length: 20)]
    private ?string $telephone = null;

    #[ORM\Column(type: 'string', nullable: true, length: 100)]
    private ?string $email = null;

    #[ORM\Column(type: 'string', nullable: true, length: 50)]
    private ?string $modePaiement = null;

    #[ORM\Column(type: 'smallfloat', nullable: true)]
    private ?string $fraisLivraison = null;

    #[ORM\Column(type: 'smallfloat', nullable: true)]
    private ?string $montantHT = null;

    #[ORM\Column(type: 'smallfloat', nullable: true)]
    private ?string $montantTVA = null;

    #[ORM\Column(type: 'smallfloat', nullable: true)]
    private ?string $montantTTC = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $user_id = null;

    public function getIdCommande(): ?int
    {
        return $this->idCommande;
    }

    public function setIdCommande(int $idCommande): self
    {
        $this->idCommande = $idCommande;
        return $this;
    }

    public function getReference(): ?string
    {
        return $this->reference;
    }

    public function setReference(?string $reference): static
    {
        $this->reference = $reference;

        return $this;
    }

    public function getDateCommande(): ?\DateTime
    {
        return $this->dateCommande;
    }

    public function setDateCommande(?\DateTime $dateCommande): static
    {
        $this->dateCommande = $dateCommande;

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

    public function getCIN(): ?int
    {
        return $this->CIN;
    }

    public function setCIN(int $CIN): static
    {
        $this->CIN = $CIN;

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

    public function getTelephone(): ?string
    {
        return $this->telephone;
    }

    public function setTelephone(?string $telephone): static
    {
        $this->telephone = $telephone;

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

    public function getModePaiement(): ?string
    {
        return $this->modePaiement;
    }

    public function setModePaiement(?string $modePaiement): static
    {
        $this->modePaiement = $modePaiement;

        return $this;
    }

    public function getFraisLivraison(): ?float
    {
        return $this->fraisLivraison;
    }

    public function setFraisLivraison(?float $fraisLivraison): static
    {
        $this->fraisLivraison = $fraisLivraison;

        return $this;
    }

    public function getMontantHT(): ?float
    {
        return $this->montantHT;
    }

    public function setMontantHT(?float $montantHT): static
    {
        $this->montantHT = $montantHT;

        return $this;
    }

    public function getMontantTVA(): ?float
    {
        return $this->montantTVA;
    }

    public function setMontantTVA(?float $montantTVA): static
    {
        $this->montantTVA = $montantTVA;

        return $this;
    }

    public function getMontantTTC(): ?float
    {
        return $this->montantTTC;
    }

    public function setMontantTTC(?float $montantTTC): static
    {
        $this->montantTTC = $montantTTC;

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
