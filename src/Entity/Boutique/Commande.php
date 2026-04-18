<?php

namespace App\Entity\Boutique;

<<<<<<< HEAD
use App\Entity\Utilisateur\User;
=======
use App\Entity\User;
>>>>>>> origin/HEDI_WEB1
use App\Repository\Boutique\CommandeRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: CommandeRepository::class)]
#[ORM\Table(name: 'commande')]
class Commande
{
    public const STATUTS = ['EN_ATTENTE', 'VALIDEE', 'ANNULEE', 'LIVREE', 'PANIER_SAUVE'];
    public const MODES_PAIEMENT = ['CB', 'ESPECES', 'VIREMENT', 'NON_DEFINI'];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'idCommande')]
    private ?int $id = null;

    #[ORM\Column(length: 50, unique: true, nullable: true)]
    private ?string $reference = null;

    #[ORM\Column(name: 'dateCommande', type: 'datetime', nullable: true)]
    private ?\DateTimeInterface $dateCommande = null;

    #[ORM\Column(length: 20, nullable: true)]
    #[Assert\Choice(choices: self::STATUTS, message: 'Selectionnez un statut valide.')]
    private ?string $statut = 'EN_ATTENTE';

    #[ORM\Column(length: 200)]
    #[Assert\NotBlank(message: 'Le nom est obligatoire.')]
<<<<<<< HEAD
=======
    #[Assert\Length(
        min: 2,
        max: 200,
        minMessage: 'Le nom doit contenir au moins 2 caracteres.',
        maxMessage: 'Le nom ne doit pas depasser 200 caracteres.'
    )]
>>>>>>> origin/HEDI_WEB1
    private ?string $nom = null;

    #[ORM\Column(length: 200)]
    #[Assert\NotBlank(message: 'Le prenom est obligatoire.')]
<<<<<<< HEAD
=======
    #[Assert\Length(
        min: 2,
        max: 200,
        minMessage: 'Le prenom doit contenir au moins 2 caracteres.',
        maxMessage: 'Le prenom ne doit pas depasser 200 caracteres.'
    )]
>>>>>>> origin/HEDI_WEB1
    private ?string $prenom = null;

    #[ORM\Column(name: 'CIN')]
    #[Assert\NotNull(message: 'Le CIN est obligatoire.')]
    #[Assert\Range(
        min: 10000000,
        max: 99999999,
        notInRangeMessage: 'Le CIN doit contenir exactement 8 chiffres.'
    )]
    private ?int $cin = null;

    #[ORM\Column(length: 200)]
    #[Assert\NotBlank(message: 'La localisation est obligatoire.')]
<<<<<<< HEAD
    private ?string $localisation = null;

    #[ORM\Column(length: 20, nullable: true)]
=======
    #[Assert\Length(
        min: 3,
        max: 200,
        minMessage: 'La localisation doit contenir au moins 3 caracteres.',
        maxMessage: 'La localisation ne doit pas depasser 200 caracteres.'
    )]
    private ?string $localisation = null;

    #[ORM\Column(length: 20, nullable: true)]
    #[Assert\Length(max: 20, maxMessage: 'Le telephone ne doit pas depasser 20 caracteres.')]
>>>>>>> origin/HEDI_WEB1
    #[Assert\Regex(
        pattern: '/^(?:\\+216\\s?)?[0-9]{8}$/',
        message: 'Le telephone doit contenir 8 chiffres, avec +216 optionnel.'
    )]
    private ?string $telephone = null;

    #[ORM\Column(length: 100, nullable: true)]
<<<<<<< HEAD
=======
    #[Assert\Length(max: 100, maxMessage: "L'email ne doit pas depasser 100 caracteres.")]
>>>>>>> origin/HEDI_WEB1
    #[Assert\Email(message: 'Veuillez saisir un email valide.')]
    private ?string $email = null;

    #[ORM\Column(name: 'modePaiement', length: 50, nullable: true)]
    #[Assert\Choice(choices: self::MODES_PAIEMENT, message: 'Selectionnez un mode de paiement valide.')]
    private ?string $modePaiement = 'NON_DEFINI';

    #[ORM\Column(name: 'fraisLivraison', type: 'float', nullable: true)]
    #[Assert\PositiveOrZero(message: 'Les frais de livraison doivent etre positifs.')]
    private ?float $fraisLivraison = 0.0;

    #[ORM\Column(name: 'montantHT', type: 'float', nullable: true)]
    private ?float $montantHT = 0.0;

    #[ORM\Column(name: 'montantTVA', type: 'float', nullable: true)]
    private ?float $montantTVA = 0.0;

    #[ORM\Column(name: 'montantTTC', type: 'float', nullable: true)]
    private ?float $montantTTC = 0.0;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'user_id', referencedColumnName: 'id_user', nullable: true, onDelete: 'SET NULL')]
    private ?User $user = null;

    /**
     * @var Collection<int, LigneCommande>
     */
    #[ORM\OneToMany(mappedBy: 'commande', targetEntity: LigneCommande::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $lignes;

    public function __construct()
    {
        $this->lignes = new ArrayCollection();
        $this->dateCommande = new \DateTime();
        $this->statut = 'EN_ATTENTE';
        $this->modePaiement = 'NON_DEFINI';
        $this->fraisLivraison = 0.0;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getReference(): ?string
    {
        return $this->reference;
    }

    public function setReference(?string $reference): static
    {
        $this->reference = $reference ? trim($reference) : null;

        return $this;
    }

    public function getDateCommande(): ?\DateTimeInterface
    {
        return $this->dateCommande;
    }

    public function setDateCommande(?\DateTimeInterface $dateCommande): static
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
        $this->statut = $statut ? strtoupper(trim($statut)) : null;

        return $this;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(string $nom): static
    {
        $this->nom = trim($nom);

        return $this;
    }

    public function getPrenom(): ?string
    {
        return $this->prenom;
    }

    public function setPrenom(string $prenom): static
    {
        $this->prenom = trim($prenom);

        return $this;
    }

    public function getCin(): ?int
    {
        return $this->cin;
    }

    public function setCin(?int $cin): static
    {
        $this->cin = $cin;

        return $this;
    }

    public function getLocalisation(): ?string
    {
        return $this->localisation;
    }

    public function setLocalisation(string $localisation): static
    {
        $this->localisation = trim($localisation);

        return $this;
    }

    public function getTelephone(): ?string
    {
        return $this->telephone;
    }

    public function setTelephone(?string $telephone): static
    {
        $this->telephone = $telephone ? trim($telephone) : null;

        return $this;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(?string $email): static
    {
        $this->email = $email ? strtolower(trim($email)) : null;

        return $this;
    }

    public function getModePaiement(): ?string
    {
        return $this->modePaiement;
    }

    public function setModePaiement(?string $modePaiement): static
    {
        $this->modePaiement = $modePaiement ? strtoupper(trim($modePaiement)) : null;

        return $this;
    }

    public function getFraisLivraison(): ?float
    {
        return $this->fraisLivraison;
    }

    public function setFraisLivraison(?float $fraisLivraison): static
    {
        $this->fraisLivraison = $fraisLivraison ?? 0.0;

        return $this;
    }

    public function getMontantHT(): ?float
    {
        return $this->montantHT;
    }

    public function setMontantHT(?float $montantHT): static
    {
        $this->montantHT = $montantHT ?? 0.0;

        return $this;
    }

    public function getMontantTVA(): ?float
    {
        return $this->montantTVA;
    }

    public function setMontantTVA(?float $montantTVA): static
    {
        $this->montantTVA = $montantTVA ?? 0.0;

        return $this;
    }

    public function getMontantTTC(): ?float
    {
        return $this->montantTTC;
    }

    public function setMontantTTC(?float $montantTTC): static
    {
        $this->montantTTC = $montantTTC ?? 0.0;

        return $this;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;

        return $this;
    }

    /**
     * @return Collection<int, LigneCommande>
     */
    public function getLignes(): Collection
    {
        return $this->lignes;
    }

    public function addLigne(LigneCommande $ligne): static
    {
        if (!$this->lignes->contains($ligne)) {
            $this->lignes->add($ligne);
            $ligne->setCommande($this);
        }

        $this->recalculateTotals();

        return $this;
    }

    public function removeLigne(LigneCommande $ligne): static
    {
        if ($this->lignes->removeElement($ligne) && $ligne->getCommande() === $this) {
            $ligne->setCommande(null);
        }

        $this->recalculateTotals();

        return $this;
    }

    public function recalculateTotals(float $tvaRate = 0.19): void
    {
        $ht = 0.0;
        foreach ($this->lignes as $ligne) {
            $ligne->syncSousTotal();
            $ht += (float) $ligne->getSousTotal();
        }

        $tva = $ht * $tvaRate;
        $ttc = $ht + $tva + ((float) $this->fraisLivraison);

        $this->montantHT = round($ht, 2);
        $this->montantTVA = round($tva, 2);
        $this->montantTTC = round($ttc, 2);
    }

    public function getStatutLabel(): string
    {
        return match ($this->statut) {
            'VALIDEE' => 'Validee',
            'ANNULEE' => 'Annulee',
            'LIVREE' => 'Livree',
            'PANIER_SAUVE' => 'Panier sauve',
            default => 'En attente',
        };
    }
}
