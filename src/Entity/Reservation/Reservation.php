<?php

namespace App\Entity\Reservation;

use App\Entity\Destination\Destination;
use App\Repository\ReservationRepository;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ReservationRepository::class)]
#[ORM\Table(name: 'reservation')]
class Reservation
{
    public const TERRAINS = ['Montagne', 'Cotiere', 'Desertique', 'Forestiere'];
    public const DIFFICULTES = ['Facile', 'Moderee', 'Difficile'];
    public const STATUTS = ['en_attente', 'validee', 'refusee'];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'reservations')]
    #[ORM\JoinColumn(name: 'destination_id', nullable: true)]
    #[Assert\NotNull(message: 'La destination est obligatoire.')]
    private ?Destination $destination = null;

    #[ORM\Column(name: 'date_reservation', type: 'date', nullable: true)]
    #[Assert\NotNull(message: 'La date de reservation est obligatoire.')]
    #[Assert\GreaterThanOrEqual(value: 'tomorrow', message: 'La date de reservation doit etre a partir de demain.')]
    private ?\DateTimeInterface $dateReservation = null;

    #[ORM\Column(name: 'participants', nullable: true)]
    #[Assert\NotNull(message: 'Le nombre de participants est obligatoire.')]
    #[Assert\Range(min: 1, max: 10, notInRangeMessage: 'Le nombre de participants doit etre entre {{ min }} et {{ max }}.')]
    private ?int $participants = 1;

    #[ORM\Column(name: 'terrain', length: 50, nullable: true)]
    #[Assert\NotBlank(message: 'Le type de terrain est obligatoire.')]
    #[Assert\Choice(choices: self::TERRAINS, message: 'Selectionnez un type de terrain valide.')]
    private ?string $terrain = null;

    #[ORM\Column(length: 50, nullable: true)]
    #[Assert\NotBlank(message: 'La difficulte est obligatoire.')]
    #[Assert\Choice(choices: self::DIFFICULTES, message: 'Selectionnez un niveau de difficulte valide.')]
    private ?string $difficulte = null;

    #[ORM\Column(name: 'nom', length: 100, nullable: true)]
    #[Assert\NotBlank(message: 'Le nom du client est obligatoire.')]
    #[Assert\Length(
        min: 3,
        max: 100,
        minMessage: 'Le nom du client doit contenir au moins 3 caracteres.',
        maxMessage: 'Le nom du client ne doit pas depasser 100 caracteres.'
    )]
    private ?string $nomClient = null;

    #[ORM\Column(length: 100, nullable: true)]
    #[Assert\NotBlank(message: 'L email est obligatoire.')]
    #[Assert\Email(message: 'Veuillez saisir une adresse email valide.')]
    #[Assert\Length(max: 100, maxMessage: 'L email ne doit pas depasser {{ limit }} caracteres.')]
    private ?string $email = null;

    #[ORM\Column(length: 20, nullable: true)]
    #[Assert\NotBlank(message: 'Le telephone est obligatoire.')]
    #[Assert\Regex(pattern: '/^[0-9]{8}$/', message: 'Le numero de telephone doit contenir exactement 8 chiffres.')]
    private ?string $telephone = null;

    #[ORM\Column(length: 20, nullable: true)]
    #[Assert\NotBlank(message: 'Le statut est obligatoire.')]
    #[Assert\Choice(choices: self::STATUTS, message: 'Selectionnez un statut valide.')]
    private ?string $statut = 'en_attente';

    #[ORM\Column(name: 'user_id', nullable: true)]
    private ?int $userId = null;

    private ?\DateTimeInterface $createdAt = null;

    public function __construct()
    {
        $this->dateReservation = new \DateTime('+7 days');
        $this->createdAt = new \DateTime();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDestination(): ?Destination
    {
        return $this->destination;
    }

    public function setDestination(?Destination $destination): static
    {
        $this->destination = $destination;

        return $this;
    }

    public function getDateReservation(): ?\DateTimeInterface
    {
        return $this->dateReservation;
    }

    public function setDateReservation(?\DateTimeInterface $dateReservation): static
    {
        $this->dateReservation = $dateReservation;

        return $this;
    }

    public function getParticipants(): ?int
    {
        return $this->participants;
    }

    public function setParticipants(int $participants): static
    {
        $this->participants = $participants;

        return $this;
    }

    public function getTerrain(): ?string
    {
        return $this->terrain;
    }

    public function setTerrain(?string $terrain): static
    {
        $this->terrain = $terrain !== null ? trim($terrain) : null;

        return $this;
    }

    public function getDifficulte(): ?string
    {
        return $this->difficulte;
    }

    public function setDifficulte(?string $difficulte): static
    {
        $this->difficulte = $difficulte !== null ? trim($difficulte) : null;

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

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = strtolower(trim($email));

        return $this;
    }

    public function getTelephone(): ?string
    {
        return $this->telephone;
    }

    public function setTelephone(string $telephone): static
    {
        $this->telephone = trim($telephone);

        return $this;
    }

    public function getStatut(): ?string
    {
        return $this->statut;
    }

    public function setStatut(string $statut): static
    {
        $this->statut = trim($statut);

        return $this;
    }

    public function getStatutLabel(): string
    {
        return match ($this->statut) {
            'validee' => 'Validee',
            'refusee' => 'Refusee',
            default => 'En attente',
        };
    }

    public function getUserId(): ?int
    {
        return $this->userId;
    }

    public function setUserId(?int $userId): static
    {
        $this->userId = $userId;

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
}
