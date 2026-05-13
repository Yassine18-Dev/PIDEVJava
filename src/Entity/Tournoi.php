<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

#[ORM\Entity]
#[ORM\Table(name: 'tournoi')]
class Tournoi
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(name: 'nom', length: 255)]
    private ?string $nom = null;

    #[ORM\Column(name: 'lieu', length: 255)]
    private ?string $lieu = null;

    #[ORM\Column(name: 'dateDebut', length: 100)]
    private ?string $dateDebut = null;

    #[ORM\Column(name: 'dateFin', length: 100)]
    private ?string $dateFin = null;

    #[ORM\Column(name: 'prix_inscription', type: 'decimal', precision: 10, scale: 2)]
    private ?string $prixInscription = null;

    #[ORM\Column(name: 'max_participants')]
    private ?int $maxParticipants = null;

    #[ORM\Column(name: 'current_participants')]
    private ?int $currentParticipants = 0;

    #[ORM\Column(name: 'discount_price', type: 'decimal', precision: 10, scale: 2, nullable: true)]
    private ?string $discountPrice = null;

    #[ORM\OneToMany(mappedBy: 'tournoi', targetEntity: InscriptionTeamTournoi::class)]
    private Collection $teamInscriptions;

    public function __construct()
    {
        $this->teamInscriptions = new ArrayCollection();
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
        $this->nom = $nom;
        return $this;
    }

    public function getLieu(): ?string
    {
        return $this->lieu;
    }

    public function setLieu(string $lieu): static
    {
        $this->lieu = $lieu;
        return $this;
    }

    public function getDateDebut(): ?string
    {
        return $this->dateDebut;
    }

    public function setDateDebut(string $dateDebut): static
    {
        $this->dateDebut = $dateDebut;
        return $this;
    }

    public function getDateFin(): ?string
    {
        return $this->dateFin;
    }

    public function setDateFin(string $dateFin): static
    {
        $this->dateFin = $dateFin;
        return $this;
    }

    public function getPrixInscription(): ?float
    {
        return $this->prixInscription !== null ? (float) $this->prixInscription : null;
    }

    public function setPrixInscription(float|string $prixInscription): static
    {
        $this->prixInscription = (string) $prixInscription;
        return $this;
    }

    public function getMaxParticipants(): ?int
    {
        return $this->maxParticipants;
    }

    public function setMaxParticipants(int $maxParticipants): static
    {
        $this->maxParticipants = $maxParticipants;
        return $this;
    }

    public function getCurrentParticipants(): ?int
    {
        return $this->currentParticipants;
    }

    public function setCurrentParticipants(int $currentParticipants): static
    {
        $this->currentParticipants = $currentParticipants;
        return $this;
    }

    public function getDiscountPrice(): ?float
    {
        return $this->discountPrice !== null ? (float) $this->discountPrice : null;
    }

    public function setDiscountPrice(float|string|null $discountPrice): static
    {
        $this->discountPrice = $discountPrice !== null ? (string) $discountPrice : null;
        return $this;
    }

    public function getPrixFinal(): ?float
    {
        if ($this->getDiscountPrice() !== null && $this->getDiscountPrice() > 0) {
            return $this->getDiscountPrice();
        }

        return $this->getPrixInscription();
    }

    public function isDiscountAvailable(): bool
    {
        return $this->getDiscountPrice() !== null
            && $this->getDiscountPrice() > 0
            && $this->getPrixInscription() !== null
            && $this->getDiscountPrice() < $this->getPrixInscription();
    }

    public function isFull(): bool
    {
        return $this->currentParticipants >= $this->maxParticipants;
    }

    public function incrementParticipants(): static
    {
        $this->currentParticipants++;
        return $this;
    }

    public function decrementParticipants(): static
    {
        if ($this->currentParticipants > 0) {
            $this->currentParticipants--;
        }

        return $this;
    }

    public function getStatut(): string
    {
        if ($this->dateFin && strtotime($this->dateFin) < time()) {
            return 'TERMINE';
        }

        return 'EN_COURS';
    }

    public function getTeamInscriptions(): Collection
    {
        return $this->teamInscriptions;
    }

    public function __toString(): string
{
    return $this->nom ?? 'Tournoi';
}
}