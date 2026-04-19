<?php

namespace App\Entity;

use App\Repository\DestinationRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\Validator\Constraints as Assert;
use Vich\UploaderBundle\Mapping\Annotation as Vich;

#[Vich\Uploadable]
#[ORM\Entity(repositoryClass: DestinationRepository::class)]
#[ORM\Table(name: 'destination')]
class Destination
{
    public const REGIONS = ['Grand Tunis', 'Cap Bon', 'Nord-Ouest', 'Sahel', 'Centre', 'Sud-Ouest', 'Sud-Est'];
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
    #[Assert\Length(min: 3, max: 150)]
    private ?string $nom = null;

    #[ORM\Column(type: 'text', nullable: true)]
    #[Assert\NotBlank(message: 'La description est obligatoire.')]
    #[Assert\Length(min: 10)]
    private ?string $description = null;

    #[ORM\Column(length: 100, nullable: true)]
    #[Assert\NotBlank(message: 'La region est obligatoire.')]
    #[Assert\Choice(choices: self::REGIONS, message: 'Selectionnez une region valide.')]
    private ?string $region = null;

    #[ORM\Column(length: 50, nullable: true)]
    #[Assert\NotBlank(message: 'La ville est obligatoire.')]
    private ?string $ville = null;

    #[ORM\Column(length: 100, nullable: true)]
    #[Assert\NotBlank(message: 'L adresse est obligatoire.')]
    private ?string $adresse = null;

    #[ORM\Column(name: 'date_voyage', type: 'datetime', nullable: true)]
    #[Assert\NotNull(message: 'La date du voyage est obligatoire.')]
    private ?\DateTimeInterface $dateVoyage = null;

    #[ORM\Column(length: 50, nullable: true)]
    #[Assert\NotBlank(message: 'Le statut est obligatoire.')]
    #[Assert\Choice(choices: self::STATUTS, message: 'Selectionnez un statut valide.')]
    private ?string $statut = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    private ?string $image = null;

    #[Vich\UploadableField(mapping: 'destination_images', fileNameProperty: 'image')]
    private ?File $imageFile = null;

    #[ORM\Column(length: 50, nullable: true)]
    #[Assert\NotBlank(message: 'La duree est obligatoire.')]
    private ?string $duree = null;

    #[ORM\Column(length: 50, nullable: true)]
    #[Assert\NotBlank(message: 'La difficulte est obligatoire.')]
    #[Assert\Choice(choices: self::DIFFICULTES, message: 'Selectionnez une difficulte valide.')]
    private ?string $difficulte = null;

    #[ORM\Column(type: 'decimal', precision: 2, scale: 1, nullable: true)]
    #[Assert\Range(min: 0, max: 5, notInRangeMessage: 'La note doit etre comprise entre {{ min }} et {{ max }}.')]
    private ?string $note = null;

    #[ORM\Column(name: 'updated_at', type: 'datetime', nullable: true)]
    private ?\DateTimeInterface $updatedAt = null;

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

    public function getRegion(): ?string
    {
        return $this->region;
    }

    public function setRegion(string $region): static
    {
        $this->region = $region;

        return $this;
    }

    public function getVille(): ?string
    {
        return $this->ville;
    }

    public function setVille(string $ville): static
    {
        $this->ville = $ville;

        return $this;
    }

    public function getAdresse(): ?string
    {
        return $this->adresse;
    }

    public function setAdresse(string $adresse): static
    {
        $this->adresse = $adresse;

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

    public function setStatut(string $statut): static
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

    public function setImageFile(?File $imageFile = null): void
    {
        $this->imageFile = $imageFile;

        if (null !== $imageFile) {
            $this->updatedAt = new \DateTime();
        }
    }

    public function getImageFile(): ?File
    {
        return $this->imageFile;
    }

    public function getDuree(): ?string
    {
        return $this->duree;
    }

    public function setDuree(string $duree): static
    {
        $this->duree = $duree;

        return $this;
    }

    public function getDifficulte(): ?string
    {
        return $this->difficulte;
    }

    public function setDifficulte(string $difficulte): static
    {
        $this->difficulte = $difficulte;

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

    public function getUpdatedAt(): ?\DateTimeInterface
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(?\DateTimeInterface $updatedAt): static
    {
        $this->updatedAt = $updatedAt;

        return $this;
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
