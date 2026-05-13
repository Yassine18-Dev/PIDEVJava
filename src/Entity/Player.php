<?php

namespace App\Entity;

use App\Repository\PlayerRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PlayerRepository::class)]
#[ORM\Table(name: 'player')]
class Player
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(name: 'username', length: 100)]
    private string $username = '';

    #[ORM\Column(name: 'rank_level', length: 100, nullable: true)]
    private ?string $rankLevel = null;

    #[ORM\Column(name: 'preferred_game', length: 100, nullable: true)]
    private ?string $preferredGame = null;

    #[ORM\Column(name: 'elo_score', nullable: true)]
    private ?int $eloScore = 0;

    #[ORM\Column(name: 'is_free_agent', nullable: true)]
    private ?bool $isFreeAgent = true;

    #[ORM\Column(name: 'registered_at', length: 100, nullable: true)]
    private ?string $registeredAt = null;

    #[ORM\ManyToOne(targetEntity: Team::class, inversedBy: 'players')]
    #[ORM\JoinColumn(name: 'team_id', referencedColumnName: 'id', nullable: true)]
    private ?Team $team = null;

    public function __construct()
    {
        $this->registeredAt = date('Y-m-d H:i:s');
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUsername(): string
    {
        return $this->username;
    }

    public function setUsername(string $username): static
    {
        $this->username = $username;
        return $this;
    }

    public function getRankLevel(): ?string
    {
        return $this->rankLevel;
    }

    public function setRankLevel(?string $rankLevel): static
    {
        $this->rankLevel = $rankLevel;
        return $this;
    }

    public function getPreferredGame(): ?string
    {
        return $this->preferredGame;
    }

    public function setPreferredGame(?string $preferredGame): static
    {
        $this->preferredGame = $preferredGame;
        return $this;
    }

    public function getEloScore(): ?int
    {
        return $this->eloScore;
    }

    public function setEloScore(?int $eloScore): static
    {
        $this->eloScore = $eloScore;
        return $this;
    }

    public function isFreeAgent(): ?bool
    {
        return $this->isFreeAgent;
    }

    public function setIsFreeAgent(?bool $isFreeAgent): static
    {
        $this->isFreeAgent = $isFreeAgent;
        return $this;
    }

    public function getRegisteredAt(): ?string
    {
        return $this->registeredAt;
    }

    public function setRegisteredAt(?string $registeredAt): static
    {
        $this->registeredAt = $registeredAt;
        return $this;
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

    public function __toString(): string
    {
        return $this->username;
    }
}