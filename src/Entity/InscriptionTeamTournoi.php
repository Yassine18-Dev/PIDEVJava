<?php

namespace App\Entity;

use App\Repository\InscriptionTeamTournoiRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: InscriptionTeamTournoiRepository::class)]
#[ORM\Table(name: 'inscription_team_tournoi')]
class InscriptionTeamTournoi
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Team::class, inversedBy: 'inscriptions')]
    #[ORM\JoinColumn(name: 'team_id', referencedColumnName: 'id', nullable: false)]
    private ?Team $team = null;

    #[ORM\ManyToOne(targetEntity: Tournoi::class, inversedBy: 'teamInscriptions')]
    #[ORM\JoinColumn(name: 'tournoi_id', referencedColumnName: 'id', nullable: false)]
    private ?Tournoi $tournoi = null;

    #[ORM\Column(name: 'date_inscription', length: 100, nullable: true)]
    private ?string $dateInscription = null;

    #[ORM\Column(name: 'statut', length: 50, nullable: true)]
    private ?string $statut = 'PENDING';

    #[ORM\Column(name: 'montant', type: 'decimal', precision: 10, scale: 2, nullable: true)]
    private ?string $montant = null;

    public function __construct()
    {
        $this->dateInscription = date('Y-m-d H:i:s');
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTeam(): ?Team
    {
        return $this->team;
    }

    public function setTeam(?Team $team): static
    {
        $this->team = $team;
        return $this;
    }

    public function getTournoi(): ?Tournoi
    {
        return $this->tournoi;
    }

    public function setTournoi(?Tournoi $tournoi): static
    {
        $this->tournoi = $tournoi;
        return $this;
    }

    public function getDateInscription(): ?string
    {
        return $this->dateInscription;
    }

    public function setDateInscription(?string $dateInscription): static
    {
        $this->dateInscription = $dateInscription;
        return $this;
    }

    public function getStatut(): ?string
    {
        return $this->statut;
    }

    public function setStatut(?string $statut): static
    {
        $this->statut = $statut;
        return $this;
    }

    public function getMontant(): ?float
    {
        return $this->montant !== null
            ? (float) $this->montant
            : null;
    }

    public function setMontant(float|string|null $montant): static
    {
        $this->montant = $montant !== null
            ? (string) $montant
            : null;

        return $this;
    }
}