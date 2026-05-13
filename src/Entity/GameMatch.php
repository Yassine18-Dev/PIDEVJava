<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'matchs')]
class GameMatch
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id')]
    private ?int $id = null;

    #[ORM\Column(name: 'equipe1', length: 255)]
    private ?string $equipe1 = null;

    #[ORM\Column(name: 'equipe2', length: 255)]
    private ?string $equipe2 = null;

    #[ORM\Column(name: 'dateMatch', length: 100)]
    private ?string $dateMatch = null;

    #[ORM\Column(name: 'heureMatch', length: 10, nullable: true)]
    private ?string $heureMatch = null;

    #[ORM\Column(name: 'score', length: 100)]
    private ?string $score = '0-0';

    #[ORM\ManyToOne(targetEntity: Tournoi::class)]
    #[ORM\JoinColumn(name: 'tournoi_id', referencedColumnName: 'id', nullable: true)]
    private ?Tournoi $tournoi = null;

    #[ORM\ManyToOne(targetEntity: Team::class)]
    #[ORM\JoinColumn(name: 'team1_id', referencedColumnName: 'id', nullable: true)]
    private ?Team $team1 = null;

    #[ORM\ManyToOne(targetEntity: Team::class)]
    #[ORM\JoinColumn(name: 'team2_id', referencedColumnName: 'id', nullable: true)]
    private ?Team $team2 = null;

    #[ORM\Column(name: 'rappel_envoye', type: 'boolean', nullable: true)]
    private ?bool $rappelEnvoye = false;

    #[ORM\Column(name: 'etat', length: 20, nullable: true)]
    private ?string $etat = 'A_VENIR';

    public function getId(): ?int { return $this->id; }

    public function getEquipe1(): ?string { return $this->equipe1; }
    public function setEquipe1(string $equipe1): static { $this->equipe1 = $equipe1; return $this; }

    public function getEquipe2(): ?string { return $this->equipe2; }
    public function setEquipe2(string $equipe2): static { $this->equipe2 = $equipe2; return $this; }

    public function getDateMatch(): ?string { return $this->dateMatch; }
    public function setDateMatch(string $dateMatch): static { $this->dateMatch = $dateMatch; return $this; }

    public function getHeureMatch(): ?string { return $this->heureMatch; }
    public function setHeureMatch(?string $heureMatch): static { $this->heureMatch = $heureMatch; return $this; }

    public function getScore(): ?string { return $this->score; }
    public function setScore(string $score): static { $this->score = $score; return $this; }

    public function getTournoi(): ?Tournoi { return $this->tournoi; }
    public function setTournoi(?Tournoi $tournoi): static { $this->tournoi = $tournoi; return $this; }

    public function getTeam1(): ?Team { return $this->team1; }
    public function setTeam1(?Team $team1): static { $this->team1 = $team1; return $this; }

    public function getTeam2(): ?Team { return $this->team2; }
    public function setTeam2(?Team $team2): static { $this->team2 = $team2; return $this; }

    public function isRappelEnvoye(): ?bool { return $this->rappelEnvoye; }
    public function setRappelEnvoye(?bool $rappelEnvoye): static { $this->rappelEnvoye = $rappelEnvoye; return $this; }

    public function getEtat(): ?string { return $this->etat; }
    public function setEtat(?string $etat): static { $this->etat = $etat; return $this; }

    public function getDisplayEquipe1(): string
    {
        return $this->team1?->getNom() ?? $this->equipe1 ?? 'Equipe 1';
    }

    public function getDisplayEquipe2(): string
    {
        return $this->team2?->getNom() ?? $this->equipe2 ?? 'Equipe 2';
    }


    public function getEtatAuto(): string
{
    if ($this->etat) {
        return $this->etat;
    }

    if (!$this->dateMatch) {
        return 'A_VENIR';
    }

    $dateTime = trim($this->dateMatch . ' ' . ($this->heureMatch ?? '00:00'));

    if (strtotime($dateTime) < time()) {
        return 'TERMINE';
    }

    return 'A_VENIR';
}
}