<?php

namespace App\Entity\Boutique;

use App\Repository\Boutique\MaterielRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: MaterielRepository::class)]
#[ORM\Table(name: 'materiel')]
class Materiel
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'idMateriel')]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'Le nom du materiel est obligatoire.')]
<<<<<<< HEAD
    #[Assert\Length(max: 100)]
=======
    #[Assert\Length(max: 100, maxMessage: 'Le nom du materiel ne doit pas depasser 100 caracteres.')]
>>>>>>> origin/HEDI_WEB1
    private ?string $nom = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'La description est obligatoire.')]
<<<<<<< HEAD
    #[Assert\Length(max: 100)]
=======
    #[Assert\Length(max: 100, maxMessage: 'La description ne doit pas depasser 100 caracteres.')]
>>>>>>> origin/HEDI_WEB1
    private ?string $description = null;

    #[ORM\Column(type: 'float')]
    #[Assert\NotNull(message: 'Le prix est obligatoire.')]
    #[Assert\Positive(message: 'Le prix doit etre superieur a zero.')]
    private ?float $prix = null;

    #[ORM\Column(length: 200)]
<<<<<<< HEAD
    #[Assert\Length(max: 200)]
=======
    #[Assert\Length(max: 200, maxMessage: "L'image ne doit pas depasser 200 caracteres.")]
>>>>>>> origin/HEDI_WEB1
    private ?string $image = null;

    #[ORM\Column]
    #[Assert\NotNull(message: 'La quantite est obligatoire.')]
    #[Assert\PositiveOrZero(message: 'La quantite ne peut pas etre negative.')]
    private ?int $quantite = 0;

    #[ORM\ManyToOne(inversedBy: 'materiels')]
    #[ORM\JoinColumn(name: 'idCategorie', referencedColumnName: 'idCategorie', nullable: false)]
    #[Assert\NotNull(message: 'La categorie est obligatoire.')]
    private ?Categorie $categorie = null;

    #[ORM\Column(name: 'idUser')]
    private ?int $idUser = null;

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

    public function setImage(?string $image): static
    {
        $this->image = $image ? trim($image) : null;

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
