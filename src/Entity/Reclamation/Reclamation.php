<?php

namespace App\Entity\Reclamation;

use App\Entity\Utilisateur\User;
use App\Repository\Reclamation\ReclamationRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Vich\UploaderBundle\Mapping\Annotation as Vich;
use Symfony\Component\HttpFoundation\File\File;

#[ORM\Entity(repositoryClass: ReclamationRepository::class)]
#[ORM\Table(name: 'reclamation')]
#[Vich\Uploadable]
class Reclamation
{
    public const TYPES = [
        'Reclamation',
        "Demande d'information",
        'Suggestion',
        'Probleme avec une reservation',
        'Autre',
    ];

    public const STATUTS = ['non_lu', 'lu', 'repondu'];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 50)]
    #[Assert\NotBlank(message: 'Le type est obligatoire.')]
    #[Assert\Choice(choices: self::TYPES, message: 'Selectionnez un type valide.')]
    private ?string $type = 'Reclamation';

    #[ORM\Column(type: 'text')]
    #[Assert\NotBlank(message: 'Le message est obligatoire.')]
    #[Assert\Length(
        min: 10,
        minMessage: 'Le message doit contenir au moins 10 caracteres.'
    )]
    private ?string $message = null;

    #[ORM\Column(name: 'nom_client', length: 100)]
    #[Assert\NotBlank(message: 'Le nom client est obligatoire.')]
    #[Assert\Length(
        min: 3,
        max: 100,
        minMessage: 'Le nom client doit contenir au moins 3 caracteres.',
        maxMessage: 'Le nom client ne doit pas depasser 100 caracteres.'
    )]
    private ?string $nomClient = null;

    #[ORM\Column(name: 'email_client', length: 150)]
    #[Assert\NotBlank(message: 'L email client est obligatoire.')]
    #[Assert\Email(message: 'Veuillez saisir un email valide.')]
    #[Assert\Length(max: 150, maxMessage: "L'email client ne doit pas depasser 150 caracteres.")]
    private ?string $emailClient = null;

    #[ORM\Column(name: 'date_envoi', type: 'datetime', nullable: true)]
    private ?\DateTimeInterface $dateEnvoi = null;

    #[ORM\Column(length: 20, nullable: true)]
    #[Assert\Choice(choices: self::STATUTS, message: 'Selectionnez un statut valide.')]
    private ?string $statut = 'non_lu';

    #[ORM\Column(type: 'boolean')]
    private bool $estUrgente = false;

    #[ORM\Column(name: 'reponse_admin', type: 'text', nullable: true)]
    #[Assert\Length(max: 5000, maxMessage: 'La reponse admin ne doit pas depasser 5000 caracteres.')]
    private ?string $reponseAdmin = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'user_id', referencedColumnName: 'id_user', nullable: true, onDelete: 'SET NULL')]
    private ?User $user = null;

    #[ORM\Column(name: 'piece_jointe', length: 255, nullable: true)]
    #[Assert\Length(max: 255, maxMessage: 'La piece jointe ne doit pas depasser 255 caracteres.')]
    private ?string $pieceJointe = null;

    #[Vich\UploadableField(mapping: 'reclamations_images', fileNameProperty: 'pieceJointe')]
    private ?File $imageFile = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    public function __construct()
    {
        $this->dateEnvoi = new \DateTime();
        $this->statut = 'non_lu';
        $this->type = 'Reclamation';
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(string $type): static
    {
        $this->type = trim($type);

        return $this;
    }

    public function getMessage(): ?string
    {
        return $this->message;
    }

    public function setMessage(string $message): static
    {
        $this->message = trim($message);

        return $this;
    }

    public function getNomClient(): ?string
    {
        return $this->nomClient;
    }

    public function setNomClient(string $nomClient): static
    {
        $this->nomClient = trim($nomClient);

        return $this;
    }

    public function getEmailClient(): ?string
    {
        return $this->emailClient;
    }

    public function setEmailClient(string $emailClient): static
    {
        $this->emailClient = strtolower(trim($emailClient));

        return $this;
    }

    public function getDateEnvoi(): ?\DateTimeInterface
    {
        return $this->dateEnvoi;
    }

    public function setDateEnvoi(?\DateTimeInterface $dateEnvoi): static
    {
        $this->dateEnvoi = $dateEnvoi;

        return $this;
    }

    public function getStatut(): ?string
    {
        return $this->statut ?: 'non_lu';
    }

    public function setStatut(?string $statut): static
    {
        $this->statut = $statut ? trim($statut) : null;

        return $this;
    }

    public function getReponseAdmin(): ?string
    {
        return $this->reponseAdmin;
    }

    public function setReponseAdmin(?string $reponseAdmin): static
    {
        $this->reponseAdmin = $reponseAdmin ? trim($reponseAdmin) : null;

        return $this;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;

        return $this;
    }

    public function getPieceJointe(): ?string
    {
        return $this->pieceJointe;
    }

    public function setPieceJointe(?string $pieceJointe): static
    {
        $this->pieceJointe = $pieceJointe;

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

    public function isEstUrgente(): bool
    {
        return $this->estUrgente;
    }

    public function setEstUrgente(bool $estUrgente): static
    {
        $this->estUrgente = $estUrgente;

        return $this;
    }

    public function getStatutLabel(): string
    {
        return match ($this->getStatut()) {
            'lu' => 'Lu',
            'repondu' => 'Repondu',
            default => 'Non lu',
        };
    }

    public function getStatutClass(): string
    {
        return match ($this->getStatut()) {
            'lu' => 'pill pill--lu',
            'repondu' => 'pill pill--repondu',
            default => 'pill pill--non-lu',
        };
    }
}
