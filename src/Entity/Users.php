<?php

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'users')]
class Users
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer', nullable: false)]
    private int $id_user;

    #[ORM\Column(type: 'string', nullable: false, length: 100)]
    private string $username;

    #[ORM\Column(type: 'string', nullable: false, length: 100)]
    private string $email;

    #[ORM\Column(type: 'string', nullable: false, length: 100)]
    private string $password;

    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?\DateTime $created_at = null;

    #[ORM\Column(type: 'string', nullable: true, length: 20)]
    private ?string $role = null;

    #[ORM\Column(type: 'string', nullable: true, length: 255)]
    private ?string $PhotoProfil = null;

    #[ORM\Column(type: 'string', nullable: true, length: 10)]
    private ?string $verificationCode = null;

    #[ORM\Column(type: 'boolean', nullable: true)]
    private ?bool $isVerified = null;

    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?\DateTime $verification_code_expires_at = null;

    #[ORM\Column(type: 'string', nullable: true, length: 255)]
    private ?string $profile_picture = null;

    #[ORM\Column(type: 'string', nullable: true, length: 255)]
    private ?string $id_user_str = null;

    #[ORM\Column(type: 'text', nullable: true, length: 65535)]
    private ?string $face_vector = null;

    public function getIdUser(): ?int
    {
        return $this->id_user;
    }

    public function setIdUser(int $id_user): self
    {
        $this->id_user = $id_user;
        return $this;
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

        return $this;
    }

    public function getCreatedAt(): ?\DateTime
    {
        return $this->created_at;
    }

    public function setCreatedAt(?\DateTime $created_at): static
    {
        $this->created_at = $created_at;

        return $this;
    }

    public function getRole(): ?string
    {
        return $this->role;
    }

    public function setRole(?string $role): static
    {
        $this->role = $role;

        return $this;
    }

    public function getPhotoProfil(): ?string
    {
        return $this->PhotoProfil;
    }

    public function setPhotoProfil(?string $PhotoProfil): static
    {
        $this->PhotoProfil = $PhotoProfil;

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

    public function getIsVerified(): ?bool
    {
        return $this->isVerified;
    }

    public function setIsVerified(?bool $isVerified): static
    {
        $this->isVerified = $isVerified;

        return $this;
    }

    public function getVerificationCodeExpiresAt(): ?\DateTime
    {
        return $this->verification_code_expires_at;
    }

    public function setVerificationCodeExpiresAt(?\DateTime $verification_code_expires_at): static
    {
        $this->verification_code_expires_at = $verification_code_expires_at;

        return $this;
    }

    public function getProfilePicture(): ?string
    {
        return $this->profile_picture;
    }

    public function setProfilePicture(?string $profile_picture): static
    {
        $this->profile_picture = $profile_picture;

        return $this;
    }

    public function getIdUserStr(): ?string
    {
        return $this->id_user_str;
    }

    public function setIdUserStr(?string $id_user_str): static
    {
        $this->id_user_str = $id_user_str;

        return $this;
    }

    public function getFaceVector(): ?string
    {
        return $this->face_vector;
    }

    public function setFaceVector(?string $face_vector): static
    {
        $this->face_vector = $face_vector;

        return $this;
    }

    public function isVerified(): ?bool
    {
        return $this->isVerified;
    }

}
