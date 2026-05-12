<?php

namespace App\Entity;

use App\Repository\TeamRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * Team — Entité ALIGNÉE avec javadb
 */
#[ORM\Entity(repositoryClass: TeamRepository::class)]
#[ORM\Table(name: 'team')]
class Team
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    private string $name = '';

    #[ORM\Column(length: 50)]
    private string $game = 'lol';

    #[ORM\Column(name: 'max_players', type: 'integer', options: ['default' => 5])]
    private int $maxPlayers = 5;

    #[ORM\Column(name: 'current_players', type: 'integer', options: ['default' => 0])]
    private int $currentPlayers = 0;

    #[ORM\Column(name: 'power_score', type: 'integer', options: ['default' => 0])]
    private int $powerScore = 0;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $logo = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $banner = null;

    #[ORM\Column(name: 'created_at', type: 'datetime', nullable: true)]
    private ?\DateTimeInterface $createdAt = null;

    #[ORM\Column(name: 'captain_id', type: 'integer', nullable: true)]
    private ?int $captainId = null;

    #[ORM\Column(name: 'discord_webhook_url', length: 500, nullable: true)]
    private ?string $discordWebhookUrl = null;

    // Colonnes Symfony additionnelles (déjà ajoutées par le SQL)
    #[ORM\Column(length: 140, nullable: true, unique: true)]
    private ?string $slug = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'owner_id', referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL')]
    private ?User $owner = null;

    #[ORM\Column(name: 'updated_at', type: 'datetime', nullable: true)]
    private ?\DateTimeInterface $updatedAt = null;

    #[ORM\Column(name: 'logo_name', length: 255, nullable: true)]
    private ?string $logoName = null;

    #[ORM\Column(name: 'banner_name', length: 255, nullable: true)]
    private ?string $bannerName = null;

    // ============================================================
    // RELATIONS
    // ============================================================
    #[ORM\OneToMany(mappedBy: 'team', targetEntity: Player::class)]
    private Collection $players;

    #[ORM\OneToMany(mappedBy: 'team', targetEntity: Invitation::class, orphanRemoval: true)]
    private Collection $invitations;

    #[ORM\OneToMany(mappedBy: 'team', targetEntity: TeamRequest::class, orphanRemoval: true)]
    private Collection $teamRequests;

    public function __construct()
    {
        $this->players = new ArrayCollection();
        $this->invitations = new ArrayCollection();
        $this->teamRequests = new ArrayCollection();
        $this->createdAt = new \DateTime();
    }

    // ============================================================
    // GETTERS / SETTERS
    // ============================================================
    public function getId(): ?int { return $this->id; }

    public function getName(): string { return $this->name; }
    public function setName(string $n): self
    {
        $this->name = $n;
        $this->slug = $this->generateSlug($n);
        return $this;
    }

    public function getGame(): string { return $this->game; }
    public function setGame(string $g): self { $this->game = $g; return $this; }

    public function getMaxPlayers(): int { return $this->maxPlayers; }
    public function setMaxPlayers(int $m): self { $this->maxPlayers = $m; return $this; }

    public function getCurrentPlayers(): int { return $this->currentPlayers; }
    public function setCurrentPlayers(int $c): self { $this->currentPlayers = $c; return $this; }

    public function getPowerScore(): int { return $this->powerScore; }
    public function setPowerScore(int $p): self { $this->powerScore = $p; return $this; }

    public function getLogo(): ?string { return $this->logo; }
    public function setLogo(?string $l): self { $this->logo = $l; return $this; }

    public function getBanner(): ?string { return $this->banner; }
    public function setBanner(?string $b): self { $this->banner = $b; return $this; }

    public function getCreatedAt(): ?\DateTimeInterface { return $this->createdAt; }
    public function setCreatedAt(?\DateTimeInterface $d): self { $this->createdAt = $d; return $this; }

    public function getCaptainId(): ?int { return $this->captainId; }
    public function setCaptainId(?int $cid): self { $this->captainId = $cid; return $this; }

    public function getDiscordWebhookUrl(): ?string { return $this->discordWebhookUrl; }
    public function setDiscordWebhookUrl(?string $u): self { $this->discordWebhookUrl = $u; return $this; }

    public function getSlug(): ?string { return $this->slug; }
    public function setSlug(?string $s): self { $this->slug = $s; return $this; }

    public function getOwner(): ?User { return $this->owner; }
    public function setOwner(?User $o): self { $this->owner = $o; return $this; }

    public function getUpdatedAt(): ?\DateTimeInterface { return $this->updatedAt; }
    public function setUpdatedAt(?\DateTimeInterface $d): self { $this->updatedAt = $d; return $this; }

    public function getLogoName(): ?string { return $this->logoName; }
    public function setLogoName(?string $l): self { $this->logoName = $l; return $this; }

    public function getBannerName(): ?string { return $this->bannerName; }
    public function setBannerName(?string $b): self { $this->bannerName = $b; return $this; }

    public function getPlayers(): Collection { return $this->players; }
    public function getInvitations(): Collection { return $this->invitations; }
    public function getTeamRequests(): Collection { return $this->teamRequests; }

    // ============================================================
    // MÉTIERS (équivalents Java)
    // ============================================================
    public function isFull(): bool { return $this->currentPlayers >= $this->maxPlayers; }
    public function canRecruit(): bool { return !$this->isFull(); }

    public function isCaptain(int $playerId): bool
    {
        return $this->captainId !== null && $this->captainId === $playerId;
    }

    public function hasAvailableSlot(): bool { return !$this->isFull(); }

    public function getCaptainPlayer(): ?Player
    {
        if ($this->captainId === null) return null;
        foreach ($this->players as $p) {
            if ($p->getId() === $this->captainId) return $p;
        }
        return null;
    }

    private function generateSlug(string $name): string
    {
        $slug = strtolower($name);
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
        return trim($slug, '-');
    }

    public function __toString(): string
    {
        return $this->name . ' (' . $this->game . ')';
    }
}
