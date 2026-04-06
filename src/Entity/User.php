<?php

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: 'users')]
#[UniqueEntity(fields: ['username'], message: 'Ce nom utilisateur existe deja.')]
#[UniqueEntity(fields: ['email'], message: 'Cet email existe deja.')]
class User implements UserInterface
{
    private const ADMIN_EMAIL_SUFFIX = '.tunivoyage.com@gmail.com';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id_user')]
    private ?int $id = null;

    #[ORM\Column(length: 100, unique: true)]
    #[Assert\NotBlank(message: 'Le nom utilisateur est obligatoire.')]
    #[Assert\Length(
        min: 3,
        max: 100,
        minMessage: 'Le nom utilisateur doit contenir au moins {{ limit }} caracteres.',
        maxMessage: 'Le nom utilisateur ne doit pas depasser {{ limit }} caracteres.'
    )]
    private ?string $username = null;

    #[ORM\Column(length: 100, unique: true)]
    #[Assert\NotBlank(message: 'L email est obligatoire.')]
    #[Assert\Email(message: 'Veuillez saisir un email valide.')]
    #[Assert\Length(max: 100, maxMessage: 'L email ne doit pas depasser {{ limit }} caracteres.')]
    private ?string $email = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'Le mot de passe est obligatoire.')]
    #[Assert\Length(
        min: 6,
        max: 100,
        minMessage: 'Le mot de passe doit contenir au moins {{ limit }} caracteres.',
        maxMessage: 'Le mot de passe ne doit pas depasser {{ limit }} caracteres.'
    )]
    private ?string $password = null;

    #[ORM\Column(name: 'created_at', type: 'datetime', nullable: true)]
    private ?\DateTimeInterface $createdAt = null;

    #[ORM\Column(length: 20, nullable: true)]
    #[Assert\Choice(choices: ['USER', 'ADMIN', 'ROLE_USER', 'ROLE_ADMIN'], message: 'Le role selectionne est invalide.')]
    private ?string $role = 'USER';

    #[ORM\Column(name: 'PhotoProfil', length: 255, nullable: true)]
    #[Assert\Length(max: 255, maxMessage: 'La photo de profil ne doit pas depasser {{ limit }} caracteres.')]
    private ?string $photoProfil = null;

    private ?string $motDePasse = null;

    public function __construct()
    {
        $this->createdAt = new \DateTime();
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
        $this->username = trim($username);

        return $this;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = strtolower(trim($email));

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
        return $this->isAdmin() ? 'ADMIN' : 'USER';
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
        $this->photoProfil = $photoProfil ? trim($photoProfil) : null;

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
        return (string) $this->email;
    }

    public function getRoles(): array
    {
        return $this->isAdmin() ? ['ROLE_ADMIN', 'ROLE_USER'] : ['ROLE_USER'];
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
        return $this->isAdmin() ? 'Administrateur' : 'Client';
    }

    public function isAdmin(): bool
    {
        $email = strtolower(trim((string) $this->email));

        return '' !== $email && str_ends_with($email, self::ADMIN_EMAIL_SUFFIX);
    }
}
