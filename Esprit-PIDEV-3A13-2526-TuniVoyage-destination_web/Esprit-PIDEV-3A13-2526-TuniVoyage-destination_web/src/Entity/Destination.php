<?php

namespace App\Entity;

use App\Repository\DestinationRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\Validator\Constraints as Assert;
use Vich\UploaderBundle\Mapping\Annotation as Vich;

#[ORM\Entity(repositoryClass: DestinationRepository::class)]
#[ORM\Table(name: 'destination')]
#[Vich\Uploadable]
class Destination
{
    public const REGIONS = ['Grand Tunis', 'Cap Bon', 'Nord-Est', 'Nord-Ouest', 'Sahel', 'Centre', 'Sud', 'Sud-Ouest', 'Sud-Est'];
    public const DIFFICULTES = ['Facile', 'Moderee', 'Difficile'];
    public const STATUTS = ['Ouvert', 'Ferme', 'En attente', 'Complet', 'Archive'];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'destinations')]
    #[ORM\JoinColumn(name: 'type_destination_id', nullable: true)]
    #[Assert\NotNull(message: 'Le type de destination est obligatoire.')]
    private ?TypeDestination $typeDestination = null;

    #[ORM\Column(length: 100, nullable: true)]
    #[Assert\NotBlank(message: 'Le nom est obligatoire.')]
    #[Assert\Length(
        min: 3,
        max: 100,
        minMessage: 'Le nom doit contenir au moins 3 caracteres.',
        maxMessage: 'Le nom ne doit pas depasser 100 caracteres.'
    )]
    private ?string $nom = null;

    #[ORM\Column(type: 'text', nullable: true)]
    #[Assert\NotBlank(message: 'La description est obligatoire.')]
    #[Assert\Length(
        min: 10,
        minMessage: 'La description doit contenir au moins 10 caracteres.'
    )]
    private ?string $description = null;

    #[ORM\Column(length: 100, nullable: true)]
    #[Assert\NotBlank(message: 'La region est obligatoire.')]
    #[Assert\Choice(choices: self::REGIONS, message: 'Selectionnez une region valide.')]
    private ?string $region = null;

    #[ORM\Column(length: 50, nullable: true)]
    #[Assert\NotBlank(message: 'La ville est obligatoire.')]
    #[Assert\Length(max: 50, maxMessage: 'La ville ne doit pas depasser {{ limit }} caracteres.')]
    private ?string $ville = null;

    #[ORM\Column(length: 100, nullable: true)]
    #[Assert\NotBlank(message: 'L adresse est obligatoire.')]
    #[Assert\Length(max: 100, maxMessage: 'L adresse ne doit pas depasser {{ limit }} caracteres.')]
    private ?string $adresse = null;

    #[ORM\Column(name: 'date_voyage', type: 'datetime', nullable: true)]
    #[Assert\NotNull(message: 'La date du voyage est obligatoire.')]
    private ?\DateTimeInterface $dateVoyage = null;

    #[ORM\Column(length: 50, nullable: true)]
    #[Assert\NotBlank(message: 'Le statut est obligatoire.')]
    #[Assert\Choice(choices: self::STATUTS, message: 'Selectionnez un statut valide.')]
    private ?string $statut = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255, maxMessage: "L'image ne doit pas depasser 255 caracteres.")]
    private ?string $image = null;

    #[Vich\UploadableField(mapping: 'destinations_images', fileNameProperty: 'image')]
    private ?File $imageFile = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\Column(length: 50, nullable: true)]
    #[Assert\NotBlank(message: 'La duree est obligatoire.')]
    #[Assert\Length(max: 50, maxMessage: 'La duree ne doit pas depasser {{ limit }} caracteres.')]
    private ?string $duree = null;

    #[ORM\Column(length: 50, nullable: true)]
    #[Assert\NotBlank(message: 'La difficulte est obligatoire.')]
    #[Assert\Choice(choices: self::DIFFICULTES, message: 'Selectionnez une difficulte valide.')]
    private ?string $difficulte = null;

    #[ORM\Column(type: 'decimal', precision: 2, scale: 1, nullable: true)]
    #[Assert\Range(min: 0, max: 5, notInRangeMessage: 'La note doit etre comprise entre {{ min }} et {{ max }}.')]
    private ?string $note = null;

    /**
     * @var Collection<int, Reservation>
     */
    #[ORM\OneToMany(mappedBy: 'destination', targetEntity: Reservation::class)]
    private Collection $reservations;

    /**
     * @var Collection<int, Avis>
     */
    #[ORM\OneToMany(mappedBy: 'destination', targetEntity: Avis::class, orphanRemoval: true)]
    private Collection $avis;

    public function __construct()
    {
        $this->reservations = new ArrayCollection();
        $this->avis = new ArrayCollection();
        $this->dateVoyage = new \DateTime('+7 days');
        $this->statut = 'Ouvert';
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTypeDestination(): ?TypeDestination
    {
        return $this->typeDestination;
    }

    public function setTypeDestination(?TypeDestination $typeDestination): static
    {
        $this->typeDestination = $typeDestination;

        return $this;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(?string $nom): static
    {
        $this->nom = null !== $nom ? trim($nom) : null;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = null !== $description ? trim($description) : null;

        return $this;
    }

    public function getRegion(): ?string
    {
        return $this->region;
    }

    public function setRegion(?string $region): static
    {
        $this->region = self::normalizeRegion($region);

        return $this;
    }

    public function getVille(): ?string
    {
        return $this->ville;
    }

    public function setVille(?string $ville): static
    {
        $this->ville = null !== $ville ? trim($ville) : null;

        return $this;
    }

    public function getAdresse(): ?string
    {
        return $this->adresse;
    }

    public function setAdresse(?string $adresse): static
    {
        $this->adresse = null !== $adresse ? trim($adresse) : null;

        return $this;
    }

    public function getDateVoyage(): ?\DateTimeInterface
    {
        return $this->dateVoyage;
    }

    public function setDateVoyage(?\DateTimeInterface $dateVoyage): static
    {
        $this->dateVoyage = $dateVoyage;

        return $this;
    }

    public function getStatut(): ?string
    {
        return $this->statut;
    }

    public function setStatut(?string $statut): static
    {
        $this->statut = self::normalizeStatut($statut);

        return $this;
    }

    public function getImage(): ?string
    {
        return $this->image;
    }

    public function setImage(?string $image): static
    {
        $this->image = $image ? trim($image) : null;

        return $this;
    }

    public function setImageFile(?File $imageFile = null): void
    {
        $this->imageFile = $imageFile;

        if (null !== $imageFile) {
            $this->updatedAt = new \DateTimeImmutable();
        }
    }

    public function getImageFile(): ?File
    {
        return $this->imageFile;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(?\DateTimeImmutable $updatedAt): static
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

    public function getDuree(): ?string
    {
        return $this->duree;
    }

    public function setDuree(?string $duree): static
    {
        $this->duree = null !== $duree ? trim($duree) : null;

        return $this;
    }

    public function getDifficulte(): ?string
    {
        return $this->difficulte;
    }

    public function setDifficulte(?string $difficulte): static
    {
        $this->difficulte = self::normalizeDifficulte($difficulte);

        return $this;
    }

    public function getNote(): ?string
    {
        return $this->note;
    }

    public function setNote(string|float|null $note): static
    {
        $this->note = null === $note ? null : (string) $note;

        return $this;
    }

    private static function normalizeRegion(?string $region): ?string
    {
        $region = self::normalizeNullableText($region);

        if (null === $region) {
            return null;
        }

        return match (self::normalizeLookupKey($region)) {
            'grand tunis' => 'Grand Tunis',
            'cap bon' => 'Cap Bon',
            'nord est', 'nord-est' => 'Nord-Est',
            'nord ouest', 'nord-ouest' => 'Nord-Ouest',
            'sahel' => 'Sahel',
            'centre' => 'Centre',
            'sud' => 'Sud',
            'sud est', 'sud-est' => 'Sud-Est',
            'sud ouest', 'sud-ouest' => 'Sud-Ouest',
            default => $region,
        };
    }

    private static function normalizeStatut(?string $statut): ?string
    {
        $statut = self::normalizeNullableText($statut);

        if (null === $statut) {
            return null;
        }

        return match (self::normalizeLookupKey($statut)) {
            'actif', 'active', 'dispo', 'disponible', 'ouvert' => 'Ouvert',
            'ferme' => 'Ferme',
            'en attente', 'attente' => 'En attente',
            'complet' => 'Complet',
            'archive' => 'Archive',
            default => $statut,
        };
    }

    private static function normalizeDifficulte(?string $difficulte): ?string
    {
        $difficulte = self::normalizeNullableText($difficulte);

        if (null === $difficulte) {
            return null;
        }

        return match (self::normalizeLookupKey($difficulte)) {
            'facile', 'familiale', 'facile/familiale' => 'Facile',
            'moderee', 'moderee', 'moyenne' => 'Moderee',
            'difficile', 'technique', 'technique/difficile' => 'Difficile',
            default => $difficulte,
        };
    }

    private static function normalizeNullableText(?string $value): ?string
    {
        if (null === $value) {
            return null;
        }

        $value = trim($value);

        return '' === $value ? null : $value;
    }

    private static function normalizeLookupKey(string $value): string
    {
        return strtr(mb_strtolower(trim($value)), [
            'a' => 'a',
            'à' => 'a',
            'â' => 'a',
            'c' => 'c',
            'ç' => 'c',
            'e' => 'e',
            'é' => 'e',
            'è' => 'e',
            'ê' => 'e',
            'ë' => 'e',
            'i' => 'i',
            'î' => 'i',
            'ï' => 'i',
            'o' => 'o',
            'ô' => 'o',
            'ö' => 'o',
            'u' => 'u',
            'ù' => 'u',
            'û' => 'u',
            'ü' => 'u',
        ]);
    }

    /**
     * @return Collection<int, Reservation>
     */
    public function getReservations(): Collection
    {
        return $this->reservations;
    }

    /**
     * @return Collection<int, Avis>
     */
    public function getAvis(): Collection
    {
        return $this->avis;
    }
}
