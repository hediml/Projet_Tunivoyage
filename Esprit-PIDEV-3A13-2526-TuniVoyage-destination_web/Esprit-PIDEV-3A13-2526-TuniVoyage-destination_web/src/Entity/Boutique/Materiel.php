<?php

namespace App\Entity\Boutique;

use App\Repository\Boutique\MaterielRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\HttpFoundation\File\File;
use Vich\UploaderBundle\Mapping\Annotation as Vich;

#[ORM\Entity(repositoryClass: MaterielRepository::class)]
#[ORM\Table(name: 'materiel')]
#[Vich\Uploadable]
class Materiel
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'idMateriel')]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'Le nom du materiel est obligatoire.')]
    #[Assert\Length(max: 100, maxMessage: 'Le nom du materiel ne doit pas depasser 100 caracteres.')]
    private ?string $nom = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'La description est obligatoire.')]
    #[Assert\Length(max: 100, maxMessage: 'La description ne doit pas depasser 100 caracteres.')]
    private ?string $description = null;

    #[ORM\Column(type: 'float')]
    #[Assert\NotNull(message: 'Le prix est obligatoire.')]
    #[Assert\Positive(message: 'Le prix doit etre superieur a zero.')]
    private ?float $prix = null;

    #[ORM\Column(length: 200)]
    #[Assert\Length(max: 200, maxMessage: "L'image ne doit pas depasser 200 caracteres.")]
    private ?string $image = null;

    #[ORM\Column]
    #[Assert\NotNull(message: 'La quantite est obligatoire.')]
    #[Assert\PositiveOrZero(message: 'La quantite ne peut pas etre negative.')]
    private ?int $quantite = 0;

    #[ORM\ManyToOne(inversedBy: 'materiels')]
    #[ORM\JoinColumn(name: 'idCategorie', referencedColumnName: 'id_categorie', nullable: false)]
    #[Assert\NotNull(message: 'La categorie est obligatoire.')]
    private ?Categorie $categorie = null;

    #[ORM\Column(name: 'idUser')]
    private ?int $idUser = null;

    #[Vich\UploadableField(mapping: 'boutique_images', fileNameProperty: 'image')]
    #[Assert\File(
        maxSize: '5M',
        mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
        mimeTypesMessage: 'Format accepte: jpeg, png, webp'
    )]
    private ?File $imageFile = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    /**
     * @var Collection<int, LigneCommande>
     */
    #[ORM\OneToMany(mappedBy: 'materiel', targetEntity: LigneCommande::class)]
    private Collection $lignesCommande;

    public function __construct()
    {
        $this->lignesCommande = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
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

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(string $description): static
    {
        $this->description = trim($description);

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

    public function getImagePublicPath(): ?string
    {
        $rawPath = trim((string) ($this->image ?? ''));
        if ($rawPath === '') {
            return null;
        }

        $normalized = str_replace('\\', '/', $rawPath);
        if (preg_match('#^https?://#i', $normalized)) {
            return $normalized;
        }

        if (preg_match('#(?:^|/)(tunivoyage_uploads/.+)$#i', $normalized, $matches)) {
            return '/'.ltrim((string) $matches[1], '/');
        }

        if (preg_match('#\.(jpg|jpeg|png|gif|webp|bmp)$#i', $normalized)) {
            return '/tunivoyage_uploads/boutique/'.basename($normalized);
        }

        return '/'.ltrim($normalized, '/');
    }

    public function setImage(?string $image): static
    {
        $this->image = $image ? trim($image) : null;

        return $this;
    }

    /**
     * If manually uploading a file (i.e. not using Symfony Form) ensure an instance
     * of 'UploadedFile' is injected into this setter to trigger the update. If this
     * bundle's configuration parameter 'inject_on_load' is set to 'true' this setter
     * must be able to accept an instance of 'File' as the bundle will inject one here
     * during Doctrine hydration.
     *
     * @param File|\Symfony\Component\HttpFoundation\File\UploadedFile|null $imageFile
     */
    public function setImageFile(?File $imageFile = null): void
    {
        $this->imageFile = $imageFile;

        if (null !== $imageFile) {
            // It is required that at least one field changes if you are using doctrine
            // otherwise the event listeners won't be called and the file is lost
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

    public function getQuantite(): ?int
    {
        return $this->quantite;
    }

    public function setQuantite(int $quantite): static
    {
        $this->quantite = $quantite;

        return $this;
    }

    public function getCategorie(): ?Categorie
    {
        return $this->categorie;
    }

    public function setCategorie(?Categorie $categorie): static
    {
        $this->categorie = $categorie;

        return $this;
    }

    public function getIdUser(): ?int
    {
        return $this->idUser;
    }

    public function setIdUser(?int $idUser): static
    {
        $this->idUser = $idUser;

        return $this;
    }

    public function isDisponible(): bool
    {
        return (int) $this->quantite > 0;
    }

    public function getPrixLabel(): string
    {
        return number_format((float) $this->prix, 2, '.', ' ').' DT';
    }

    /**
     * @return Collection<int, LigneCommande>
     */
    public function getLignesCommande(): Collection
    {
        return $this->lignesCommande;
    }
}
