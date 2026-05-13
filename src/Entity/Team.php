<?php

namespace App\Entity;

use App\Repository\TeamRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: TeamRepository::class)]
#[ORM\Table(name: 'team')]
#[ORM\UniqueConstraint(name: 'name', columns: ['name'])]
class Team
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(name: 'name', length: 100)]
    private string $name = '';

    #[ORM\Column(name: 'game', length: 20)]
    private string $game = '';

    #[ORM\Column(name: 'max_players')]
    private int $maxPlayers = 5;

    #[ORM\Column(name: 'current_players')]
    private int $currentPlayers = 0;

    #[ORM\Column(name: 'power_score')]
    private int $powerScore = 0;

    #[ORM\Column(name: 'logo', length: 255, nullable: true)]
    private ?string $logo = null;

    #[ORM\Column(name: 'banner', length: 255, nullable: true)]
    private ?string $banner = null;

    #[ORM\Column(name: 'created_at', length: 100, nullable: true)]
    private ?string $createdAt = null;

    #[ORM\Column(name: 'captain_id', nullable: true)]
    private ?int $captainId = null;

    #[ORM\Column(name: 'discord_webhook_url', length: 500, nullable: true)]
    private ?string $discordWebhookUrl = null;

    #[ORM\OneToMany(mappedBy: 'team', targetEntity: Player::class)]
    private Collection $players;

    #[ORM\OneToMany(mappedBy: 'team', targetEntity: InscriptionTeamTournoi::class, cascade: ['remove'])]
    private Collection $inscriptions;

    public function __construct()
    {
        $this->createdAt = date('Y-m-d H:i:s');
        $this->players = new ArrayCollection();
        $this->inscriptions = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getNom(): string
    {
        return $this->name;
    }

    public function setName(string $v): self
    {
        $this->name = $v;
        return $this;
    }

    public function setNom(string $v): self
    {
        $this->name = $v;
        return $this;
    }

    public function getGame(): string
    {
        return $this->game;
    }

    public function setGame(?string $v): self
    {
        $this->game = (string) $v;
        return $this;
    }

    public function getMaxPlayers(): int
    {
        return $this->maxPlayers;
    }

    public function setMaxPlayers(int $v): self
    {
        $this->maxPlayers = $v;
        return $this;
    }

    public function getCurrentPlayers(): int
    {
        return $this->currentPlayers;
    }

    public function setCurrentPlayers(int $v): self
    {
        $this->currentPlayers = $v;
        return $this;
    }

    public function getPowerScore(): int
    {
        return $this->powerScore;
    }

    public function setPowerScore(int $v): self
    {
        $this->powerScore = max(0, min(100, $v));
        return $this;
    }

    public function getLogo(): ?string
    {
        return $this->logo;
    }

    public function setLogo(?string $v): self
    {
        $this->logo = $v;
        return $this;
    }

    public function getBanner(): ?string
    {
        return $this->banner;
    }

    public function setBanner(?string $v): self
    {
        $this->banner = $v;
        return $this;
    }

    public function getCreatedAt(): ?string
    {
        return $this->createdAt;
    }

    public function setCreatedAt(?string $createdAt): static
    {
        $this->createdAt = $createdAt;
        return $this;
    }

    public function getCaptainId(): ?int
    {
        return $this->captainId;
    }

    public function setCaptainId(?int $v): self
    {
        $this->captainId = $v;
        return $this;
    }

    public function getDiscordWebhookUrl(): ?string
    {
        return $this->discordWebhookUrl;
    }

    public function setDiscordWebhookUrl(?string $v): self
    {
        $this->discordWebhookUrl = $v;
        return $this;
    }

    public function getPlayers(): Collection
    {
        return $this->players;
    }

    public function getInscriptions(): Collection
    {
        return $this->inscriptions;
    }

    public function isFull(): bool
    {
        return $this->currentPlayers >= $this->maxPlayers;
    }

    public function canRecruit(): bool
    {
        return !$this->isFull();
    }

    public function __toString(): string
    {
        return $this->name;
    }
}