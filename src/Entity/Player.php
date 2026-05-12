<?php

namespace App\Entity;

use App\Repository\PlayerRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * Player — Entité ALIGNÉE avec le module Java
 *
 * Toutes les colonnes correspondent EXACTEMENT au schéma javadb utilisé par Java.
 * Cela garantit une sync bidirectionnelle parfaite.
 */
#[ORM\Entity(repositoryClass: PlayerRepository::class)]
#[ORM\Table(name: 'player')]
class Player
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    // ============================================================
    // RELATION USER (OneToOne)
    // ============================================================
    #[ORM\OneToOne(inversedBy: 'player', targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'user_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    // ============================================================
    // RELATION TEAM (ManyToOne)
    // ============================================================
    #[ORM\ManyToOne(inversedBy: 'players', targetEntity: Team::class)]
    #[ORM\JoinColumn(name: 'team_id', referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL')]
    private ?Team $team = null;

    // ============================================================
    // CHAMPS DUPLIQUÉS user/player (pour cohérence Java)
    // Java utilise player.username directement.
    // On garde ces colonnes mais on sync avec user.username quand possible.
    // ============================================================
    #[ORM\Column(length: 100, nullable: true)]
    private ?string $username = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $email = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $password = null;

    // ============================================================
    // INFO GAMING
    // ============================================================
    #[ORM\Column(length: 50, nullable: true)]
    private ?string $game = null;

    #[ORM\Column(name: '`rank`', length: 50, nullable: true)]
    private ?string $rank = null;

    #[ORM\Column(name: 'league_points', type: 'integer', nullable: true, options: ['default' => 0])]
    private ?int $leaguePoints = 0;

    #[ORM\Column(name: 'registered_at', type: 'datetime', nullable: true)]
    private ?\DateTimeInterface $registeredAt = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $avatar = null;

    // ============================================================
    // STATS SPIDER CHART (5 axes - identique Java)
    // ============================================================
    #[ORM\Column(type: 'integer', nullable: true, options: ['default' => 50])]
    private ?int $vision = 50;

    #[ORM\Column(type: 'integer', nullable: true, options: ['default' => 50])]
    private ?int $shooting = 50;

    #[ORM\Column(type: 'integer', nullable: true, options: ['default' => 50])]
    private ?int $reflex = 50;

    #[ORM\Column(type: 'integer', nullable: true, options: ['default' => 50])]
    private ?int $teamplay = 50;

    #[ORM\Column(type: 'integer', nullable: true, options: ['default' => 50])]
    private ?int $communication = 50;

    // ============================================================
    // STATS PERFORMANCE
    // ============================================================
    #[ORM\Column(type: 'float', nullable: true, options: ['default' => 50.0])]
    private ?float $winrate = 50.0;

    #[ORM\Column(type: 'float', nullable: true, options: ['default' => 1.0])]
    private ?float $kda = 1.0;

    #[ORM\Column(name: 'mvp_count', type: 'integer', nullable: true, options: ['default' => 0])]
    private ?int $mvpCount = 0;

    // ============================================================
    // EMAIL CONFIRMATION
    // ============================================================
    #[ORM\Column(name: 'pending_email', length: 100, nullable: true)]
    private ?string $pendingEmail = null;

    #[ORM\Column(name: 'email_confirmation_token', length: 255, nullable: true)]
    private ?string $emailConfirmationToken = null;

    #[ORM\Column(name: 'email_token_expires', type: 'datetime', nullable: true)]
    private ?\DateTimeInterface $emailTokenExpires = null;

    #[ORM\Column(name: 'email_verified', type: 'boolean', nullable: true, options: ['default' => 1])]
    private ?bool $emailVerified = true;

    // ============================================================
    // DISCORD
    // ============================================================
    #[ORM\Column(name: 'discord_username', length: 100, nullable: true)]
    private ?string $discordUsername = null;

    #[ORM\Column(name: 'discord_tag', length: 20, nullable: true)]
    private ?string $discordTag = null;

    #[ORM\Column(name: 'discord_avatar_url', length: 255, nullable: true)]
    private ?string $discordAvatarUrl = null;

    #[ORM\Column(name: 'discord_status', length: 20, nullable: true, options: ['default' => 'OFFLINE'])]
    private ?string $discordStatus = 'OFFLINE';

    #[ORM\Column(name: 'discord_server_invite', length: 255, nullable: true)]
    private ?string $discordServerInvite = null;

    // ============================================================
    // FAVORIS (CSV : "Yasuo,Ahri,Zed")
    // ============================================================
    #[ORM\Column(name: 'favorite_champions', type: 'text', nullable: true)]
    private ?string $favoriteChampions = null;

    // ============================================================
    // INVITATIONS
    // ============================================================
    #[ORM\OneToMany(mappedBy: 'player', targetEntity: Invitation::class, orphanRemoval: true)]
    private Collection $invitations;

    #[ORM\OneToMany(mappedBy: 'player', targetEntity: TeamRequest::class, orphanRemoval: true)]
    private Collection $teamRequests;

    public function __construct()
    {
        $this->invitations = new ArrayCollection();
        $this->teamRequests = new ArrayCollection();
        $this->registeredAt = new \DateTime();
    }

    // ============================================================
    // GETTERS / SETTERS
    // ============================================================
    public function getId(): ?int { return $this->id; }

    public function getUser(): ?User { return $this->user; }
    public function setUser(?User $user): self { $this->user = $user; return $this; }

    public function getTeam(): ?Team { return $this->team; }
    public function setTeam(?Team $team): self { $this->team = $team; return $this; }

    public function getUsername(): ?string
    {
        // Priorité au username du user lié (canonique), fallback sur player.username
        if ($this->user) return $this->user->getUsername();
        return $this->username;
    }
    public function setUsername(?string $u): self
    {
        $this->username = $u;
        if ($this->user) $this->user->setUsername($u ?? '');
        return $this;
    }

    public function getEmail(): ?string
    {
        if ($this->user) return $this->user->getEmail();
        return $this->email;
    }
    public function setEmail(?string $e): self
    {
        $this->email = $e;
        if ($this->user && $e) $this->user->setEmail($e);
        return $this;
    }

    public function getPassword(): ?string { return $this->password; }
    public function setPassword(?string $p): self { $this->password = $p; return $this; }

    public function getGame(): ?string { return $this->game; }
    public function setGame(?string $g): self { $this->game = $g; return $this; }

    public function getRank(): ?string { return $this->rank; }
    public function setRank(?string $r): self { $this->rank = $r; return $this; }

    public function getLeaguePoints(): ?int { return $this->leaguePoints; }
    public function setLeaguePoints(?int $lp): self { $this->leaguePoints = $lp; return $this; }

    public function getRegisteredAt(): ?\DateTimeInterface { return $this->registeredAt; }
    public function setRegisteredAt(?\DateTimeInterface $d): self { $this->registeredAt = $d; return $this; }

    public function getAvatar(): ?string { return $this->avatar; }
    public function setAvatar(?string $a): self { $this->avatar = $a; return $this; }

    // Stats Spider Chart
    public function getVision(): ?int { return $this->vision; }
    public function setVision(?int $v): self { $this->vision = $v; return $this; }

    public function getShooting(): ?int { return $this->shooting; }
    public function setShooting(?int $s): self { $this->shooting = $s; return $this; }

    public function getReflex(): ?int { return $this->reflex; }
    public function setReflex(?int $r): self { $this->reflex = $r; return $this; }

    public function getTeamplay(): ?int { return $this->teamplay; }
    public function setTeamplay(?int $t): self { $this->teamplay = $t; return $this; }

    public function getCommunication(): ?int { return $this->communication; }
    public function setCommunication(?int $c): self { $this->communication = $c; return $this; }

    public function getWinrate(): ?float { return $this->winrate; }
    public function setWinrate(?float $w): self { $this->winrate = $w; return $this; }

    public function getKda(): ?float { return $this->kda; }
    public function setKda(?float $k): self { $this->kda = $k; return $this; }

    public function getMvpCount(): ?int { return $this->mvpCount; }
    public function setMvpCount(?int $m): self { $this->mvpCount = $m; return $this; }

    // Discord
    public function getDiscordUsername(): ?string { return $this->discordUsername; }
    public function setDiscordUsername(?string $d): self { $this->discordUsername = $d; return $this; }

    public function getDiscordTag(): ?string { return $this->discordTag; }
    public function setDiscordTag(?string $t): self { $this->discordTag = $t; return $this; }

    public function getDiscordAvatarUrl(): ?string { return $this->discordAvatarUrl; }
    public function setDiscordAvatarUrl(?string $u): self { $this->discordAvatarUrl = $u; return $this; }

    public function getDiscordStatus(): ?string { return $this->discordStatus; }
    public function setDiscordStatus(?string $s): self { $this->discordStatus = $s; return $this; }

    public function getDiscordServerInvite(): ?string { return $this->discordServerInvite; }
    public function setDiscordServerInvite(?string $i): self { $this->discordServerInvite = $i; return $this; }

    public function hasDiscordConnected(): bool
    {
        return $this->discordUsername !== null && $this->discordUsername !== '';
    }

    // Favoris
    public function getFavoriteChampions(): ?string { return $this->favoriteChampions; }
    public function setFavoriteChampions(?string $f): self { $this->favoriteChampions = $f; return $this; }

    public function getFavoriteChampionsList(): array
    {
        if (!$this->favoriteChampions) return [];
        return array_map('trim', explode(',', $this->favoriteChampions));
    }

    // Relations
    public function getInvitations(): Collection { return $this->invitations; }
    public function getTeamRequests(): Collection { return $this->teamRequests; }

    // ============================================================
    // MÉTIERS (équivalents Java)
    // ============================================================

    /**
     * Skill score (= league_points + winrate * 20)
     */
    public function getSkillScore(): int
    {
        return ($this->leaguePoints ?? 0) + (int) (($this->winrate ?? 0) * 20);
    }

    /**
     * Returns the 5 stats as an associative array for Spider Chart.
     */
    public function getStatsArray(): array
    {
        return [
            'vision'        => $this->vision ?? 50,
            'communication' => $this->communication ?? 50,
            'teamplay'      => $this->teamplay ?? 50,
            'reflex'        => $this->reflex ?? 50,
            'shooting'      => $this->shooting ?? 50,
        ];
    }

    public function __toString(): string
    {
        return ($this->getUsername() ?? 'Unknown') . ' — ' . ($this->rank ?? 'Unranked');
    }
}
