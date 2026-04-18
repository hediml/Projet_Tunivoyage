<?php

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: 'users')]
#[UniqueEntity(fields: ['username'], message: 'Ce nom utilisateur existe deja.')]
#[UniqueEntity(fields: ['email'], message: 'Cet email existe deja.')]
class User implements UserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id_user')]
    private ?int $id = null;

    #[ORM\Column(length: 180, unique: true)]
    #[Assert\NotBlank(message: 'Le nom utilisateur est obligatoire.')]
    private ?string $username = null;

    #[ORM\Column(length: 180, unique: true)]
    #[Assert\NotBlank(message: 'L email est obligatoire.')]
    #[Assert\Email(message: 'Veuillez saisir un email valide.')]
    private ?string $email = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Le mot de passe est obligatoire.')]
    private ?string $password = null;

    #[ORM\Column(name: 'created_at', type: 'datetime', nullable: true)]
    private ?\DateTimeInterface $createdAt = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $role = 'USER';

    #[ORM\Column(name: 'PhotoProfil', length: 255, nullable: true)]
    private ?string $photoProfil = null;

    #[ORM\Column(name: 'mot_de_passe', length: 255, nullable: true)]
    private ?string $motDePasse = null;

    /**
     * @var Collection<int, Destination>
     */
    #[ORM\ManyToMany(targetEntity: Destination::class)]
    #[ORM\JoinTable(name: 'user_favorite_destinations')]
    #[ORM\JoinColumn(name: 'user_id', referencedColumnName: 'id_user', onDelete: 'CASCADE')]
    #[ORM\InverseJoinColumn(name: 'destination_id', referencedColumnName: 'id', onDelete: 'CASCADE')]
    private Collection $favoriteDestinations;

    public function __construct()
    {
        $this->createdAt = new \DateTime();
        $this->favoriteDestinations = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUsername(): ?string
    {
        return $this->username;
    }

    public function setUsername(string $username): static
    {
        $this->username = $username;

        return $this;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = $email;

        return $this;
    }

    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;
        $this->motDePasse = $password;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeInterface
    {
        return $this->createdAt;
    }

    public function setCreatedAt(?\DateTimeInterface $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getRole(): ?string
    {
        return $this->role;
    }

    public function setRole(?string $role): static
    {
        $this->role = strtoupper((string) $role);

        return $this;
    }

    public function getPhotoProfil(): ?string
    {
        return $this->photoProfil;
    }

    public function setPhotoProfil(?string $photoProfil): static
    {
        $this->photoProfil = $photoProfil;

        return $this;
    }

    public function getMotDePasse(): ?string
    {
        return $this->motDePasse;
    }

    public function setMotDePasse(?string $motDePasse): static
    {
        $this->motDePasse = $motDePasse;
        if ($motDePasse) {
            $this->password = $motDePasse;
        }

        return $this;
    }

    public function getUserIdentifier(): string
    {
        return $this->email ?: (string) $this->username;
    }

    public function getRoles(): array
    {
        $role = strtoupper((string) $this->role);

        return match ($role) {
            'ADMIN' => ['ROLE_ADMIN', 'ROLE_USER'],
            default => ['ROLE_USER'],
        };
    }

    public function eraseCredentials(): void
    {
    }

    public function isPasswordValid(string $plainPassword): bool
    {
        return $plainPassword === (string) $this->password || $plainPassword === (string) $this->motDePasse;
    }

    public function getRoleLabel(): string
    {
        return strtoupper((string) $this->role) === 'ADMIN' ? 'Administrateur' : 'Client';
    }

    /**
     * @return Collection<int, Destination>
     */
    public function getFavoriteDestinations(): Collection
    {
        return $this->favoriteDestinations;
    }

    public function addFavoriteDestination(Destination $destination): static
    {
        if (!$this->favoriteDestinations->contains($destination)) {
            $this->favoriteDestinations->add($destination);
        }

        return $this;
    }

    public function removeFavoriteDestination(Destination $destination): static
    {
        $this->favoriteDestinations->removeElement($destination);

        return $this;
    }
}
