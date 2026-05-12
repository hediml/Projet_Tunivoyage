<?php

namespace App\Entity\Utilisateur;

use App\Entity\Destination\Destination;
use App\Repository\Utilisateur\UserRepository;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: 'users')]
#[UniqueEntity(fields: ['username'], message: 'Ce nom utilisateur existe deja.')]
#[UniqueEntity(fields: ['email'], message: 'Cet email existe deja.')]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    private const ADMIN_EMAIL_SUFFIX = '.tunivoyage.com@gmail.com';
    private const USER_EMAIL_SUFFIX = '@gmail.com';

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

    #[ORM\Column(name: 'isVerified', type: 'integer', options: ['default' => 0])]
    private ?int $isVerified = 0;

    #[ORM\Column(name: 'verificationCode', length: 255, nullable: true)]
    private ?string $verificationCode = null;

    #[ORM\Column(name: 'verification_code_expires_at', type: 'datetime', nullable: true)]
    private ?\DateTimeInterface $verificationCodeExpiresAt = null;

    #[ORM\Column(name: 'profile_picture', length: 255, nullable: true)]
    private ?string $profilePicture = null;

    #[ORM\Column(name: 'id_user_str', length: 255, nullable: true)]
    private ?string $idUserStr = null;

    #[ORM\Column(name: 'face_vector', type: 'text', nullable: true)]
    private ?string $faceVector = null;

    #[ORM\Column(name: 'reset_password_code', length: 255, nullable: true)]
    private ?string $resetPasswordCode = null;

    #[ORM\Column(name: 'reset_password_expires_at', type: 'datetime', nullable: true)]
    private ?\DateTimeInterface $resetPasswordExpiresAt = null;

    /**
     * @var Collection<int, Destination>
     */
    #[ORM\ManyToMany(targetEntity: Destination::class, inversedBy: 'favoritedBy')]
    #[ORM\JoinTable(name: 'user_favorite_destination')]

    #[ORM\JoinColumn(name: 'user_id', referencedColumnName: 'id_user', onDelete: 'CASCADE')]
    #[ORM\InverseJoinColumn(name: 'destination_id', referencedColumnName: 'id', onDelete: 'CASCADE')]
    private Collection $favoriteDestinations;

    private ?string $motDePasse = null;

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
        $role = strtoupper(trim((string) $this->role));

        if (in_array($role, ['ADMIN', 'ROLE_ADMIN'], true) || $this->isAdminByEmail()) {
            return 'ADMIN';
        }

        return 'USER';
    }

    public function setRole(?string $role): static
    {
        $normalized = strtoupper(trim((string) $role));
        $this->role = in_array($normalized, ['ADMIN', 'ROLE_ADMIN'], true) ? 'ADMIN' : 'USER';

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

    public function getIsVerified(): ?int
    {
        return $this->isVerified;
    }

    public function setIsVerified(int $isVerified): static
    {
        $this->isVerified = $isVerified;

        return $this;
    }

    public function getVerificationCode(): ?string
    {
        return $this->verificationCode;
    }

    public function setVerificationCode(?string $verificationCode): static
    {
        $this->verificationCode = $verificationCode;

        return $this;
    }

    public function getVerificationCodeExpiresAt(): ?\DateTimeInterface
    {
        return $this->verificationCodeExpiresAt;
    }

    public function setVerificationCodeExpiresAt(?\DateTimeInterface $expiresAt): static
    {
        $this->verificationCodeExpiresAt = $expiresAt;

        return $this;
    }

    public function getProfilePicture(): ?string
    {
        return $this->profilePicture;
    }

    public function setProfilePicture(?string $profilePicture): static
    {
        $this->profilePicture = $profilePicture;

        return $this;
    }

    public function getIdUserStr(): ?string
    {
        return $this->idUserStr;
    }

    public function setIdUserStr(?string $idUserStr): static
    {
        $this->idUserStr = $idUserStr;

        return $this;
    }

    public function getFaceVector(): ?string
    {
        return $this->faceVector;
    }

    public function setFaceVector(?string $faceVector): static
    {
        $this->faceVector = $faceVector;

        return $this;
    }

    public function getResetPasswordCode(): ?string
    {
        return $this->resetPasswordCode;
    }

    public function setResetPasswordCode(?string $resetPasswordCode): static
    {
        $this->resetPasswordCode = $resetPasswordCode;

        return $this;
    }

    public function getResetPasswordExpiresAt(): ?\DateTimeInterface
    {
        return $this->resetPasswordExpiresAt;
    }

    public function setResetPasswordExpiresAt(?\DateTimeInterface $expiresAt): static
    {
        $this->resetPasswordExpiresAt = $expiresAt;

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

    public function hasFavoriteDestination(Destination $destination): bool
    {
        return $this->favoriteDestinations->contains($destination);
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
        $role = strtoupper(trim((string) $this->role));
        if (in_array($role, ['ADMIN', 'ROLE_ADMIN'], true)) {
            return true;
        }

        return $this->isAdminByEmail();
    }

    private function isAdminByEmail(): bool
    {
        $email = strtolower(trim((string) $this->email));

        return '' !== $email && str_ends_with($email, self::ADMIN_EMAIL_SUFFIX);
    }

    #[Assert\Callback]
    public function validateEmailPolicy(ExecutionContextInterface $context): void
    {
        $email = strtolower(trim((string) $this->email));
        if ($email === '') {
            return;
        }

        if (!str_ends_with($email, self::USER_EMAIL_SUFFIX)) {
            $context->buildViolation("L'email utilisateur doit se terminer par @gmail.com.")
                ->atPath('email')
                ->addViolation();
            return;
        }

        $role = strtoupper(trim((string) $this->role));
        $isAdminRole = in_array($role, ['ADMIN', 'ROLE_ADMIN'], true);
        if ($isAdminRole && !str_ends_with($email, self::ADMIN_EMAIL_SUFFIX)) {
            $context->buildViolation("L'email administrateur doit se terminer par .tunivoyage.com@gmail.com.")
                ->atPath('email')
                ->addViolation();
        }
    }
}
