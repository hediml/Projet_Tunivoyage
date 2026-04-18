<?php

namespace App\Entity\Utilisateur;

use App\Entity\Destination\Destination;
use App\Repository\UserRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: 'users')]
#[UniqueEntity(fields: ['username'], message: 'Ce nom utilisateur existe deja.')]
#[UniqueEntity(fields: ['email'], message: 'Cet email existe deja.')]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    /**
     * Legacy suffixes kept for backward compatibility with already-created admin accounts.
     *
     * @var string[]
     */
    private const ADMIN_EMAIL_SUFFIXES = [
        '.tunivoyage.com@gmail.com',
        '.tunivoyage@gmail.com',
    ];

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

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Le mot de passe est obligatoire.')]
    #[Assert\Length(
        min: 6,
        max: 255,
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

    #[ORM\Column(name: 'verificationCode', length: 10, nullable: true)]
    private ?string $verificationCode = null;

    #[ORM\Column(name: 'isVerified', type: 'boolean', nullable: true)]
    private ?bool $isVerified = false;

    #[ORM\Column(name: 'verification_code_expires_at', type: 'datetime', nullable: true)]
    private ?\DateTimeInterface $verificationCodeExpiresAt = null;

    /**
     * @var Collection<int, Destination>
     */
    #[ORM\ManyToMany(targetEntity: Destination::class, inversedBy: 'favoritedBy')]
    #[ORM\JoinTable(name: 'user_destination_favorite')]
    #[ORM\JoinColumn(name: 'user_id', referencedColumnName: 'id_user', onDelete: 'CASCADE')]
    #[ORM\InverseJoinColumn(name: 'destination_id', referencedColumnName: 'id', onDelete: 'CASCADE')]
    private Collection $favoriteDestinations;

    public function __construct()
    {
        $this->createdAt = new \DateTime();
        $this->role = 'ROLE_USER';
        $this->isVerified = false;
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

    public function getPassword(): string
    {
        return (string) $this->password;
    }

    public function setPassword(string $hashedPassword): static
    {
        $this->password = $hashedPassword;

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
        return $this->isAdmin() ? 'ROLE_ADMIN' : 'ROLE_USER';
    }

    public function setRole(?string $role): static
    {
        $role = strtoupper(trim((string) $role));
        $this->role = match ($role) {
            'ADMIN', 'ROLE_ADMIN' => 'ROLE_ADMIN',
            default => 'ROLE_USER',
        };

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

    public function getUserIdentifier(): string
    {
        return (string) $this->email;
    }

    public function getRoles(): array
    {
        $roles = [$this->getRole() ?? 'ROLE_USER'];
        if (!in_array('ROLE_USER', $roles, true)) {
            $roles[] = 'ROLE_USER';
        }

        return array_values(array_unique($roles));
    }

    public function eraseCredentials(): void
    {
    }

    public function getRoleLabel(): string
    {
        return $this->isAdmin() ? 'Administrateur' : 'Client';
    }

    public function isAdmin(): bool
    {
        $role = strtoupper(trim((string) $this->role));
        if ('ROLE_ADMIN' === $role || 'ADMIN' === $role) {
            return true;
        }

        $email = strtolower(trim((string) $this->email));
        if ('' === $email) {
            return false;
        }

        foreach (self::ADMIN_EMAIL_SUFFIXES as $suffix) {
            if (str_ends_with($email, strtolower($suffix))) {
                return true;
            }
        }

        return false;
    }

    public function getVerificationCode(): ?string
    {
        return $this->verificationCode;
    }

    public function setVerificationCode(?string $verificationCode): static
    {
        $this->verificationCode = $verificationCode ? trim($verificationCode) : null;

        return $this;
    }

    public function getIsVerified(): ?bool
    {
        return $this->isVerified;
    }

    public function isVerified(): ?bool
    {
        return $this->isVerified;
    }

    public function setIsVerified(?bool $isVerified): static
    {
        $this->isVerified = $isVerified;

        return $this;
    }

    public function getVerificationCodeExpiresAt(): ?\DateTimeInterface
    {
        return $this->verificationCodeExpiresAt;
    }

    public function setVerificationCodeExpiresAt(?\DateTimeInterface $verificationCodeExpiresAt): static
    {
        $this->verificationCodeExpiresAt = $verificationCodeExpiresAt;

        return $this;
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
            $destination->addFavoritedBy($this);
        }

        return $this;
    }

    public function removeFavoriteDestination(Destination $destination): static
    {
        if ($this->favoriteDestinations->removeElement($destination)) {
            $destination->removeFavoritedBy($this);
        }

        return $this;
    }

    public function hasFavoriteDestination(Destination $destination): bool
    {
        return $this->favoriteDestinations->contains($destination);
    }
}
