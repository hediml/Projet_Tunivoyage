<?php

namespace App\Entity\Boutique;

use App\Repository\Boutique\CategorieRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: CategorieRepository::class)]
#[ORM\Table(name: 'categorie')]
class Categorie
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'idCategorie')]
    private ?int $id = null;

    #[ORM\Column(length: 20)]
    #[Assert\NotBlank(message: 'Le service de categorie est obligatoire.')]
<<<<<<< HEAD
    #[Assert\Length(max: 20, maxMessage: 'Le service ne doit pas depasser 20 caracteres.')]
=======
    #[Assert\Length(
        min: 2,
        max: 20,
        minMessage: 'Le service doit contenir au moins 2 caracteres.',
        maxMessage: 'Le service ne doit pas depasser 20 caracteres.'
    )]
>>>>>>> origin/HEDI_WEB1
    #[Assert\Regex(
        pattern: "/^[\\p{L}0-9\\s\\-']+$/u",
        message: 'Utilisez uniquement des lettres, chiffres, espaces, apostrophes ou tirets.'
    )]
    private ?string $service = null;

    /**
     * @var Collection<int, Materiel>
     */
    #[ORM\OneToMany(mappedBy: 'categorie', targetEntity: Materiel::class)]
    private Collection $materiels;

    public function __construct()
    {
        $this->materiels = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getService(): ?string
    {
        return $this->service;
    }

    public function setService(string $service): static
    {
        $this->service = trim($service);

        return $this;
    }

    /**
     * @return Collection<int, Materiel>
     */
    public function getMateriels(): Collection
    {
        return $this->materiels;
    }

    public function __toString(): string
    {
        return (string) $this->service;
    }
}
