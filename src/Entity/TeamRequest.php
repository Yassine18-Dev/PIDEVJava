<?php

namespace App\Entity;

use App\Repository\TeamRequestRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * TeamRequest — Joueur → Équipe (demande de rejoindre)
 *
 * ALIGNÉ avec javadb
 */
#[ORM\Entity(repositoryClass: TeamRequestRepository::class)]
#[ORM\Table(name: 'team_request')]
class TeamRequest
{
    public const STATUS_PENDING  = 'PENDING';
    public const STATUS_ACCEPTED = 'ACCEPTED';
    public const STATUS_REFUSED  = 'REFUSED';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'teamRequests', targetEntity: Team::class)]
    #[ORM\JoinColumn(name: 'team_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private ?Team $team = null;

    #[ORM\ManyToOne(inversedBy: 'teamRequests', targetEntity: Player::class)]
    #[ORM\JoinColumn(name: 'player_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private ?Player $player = null;

    #[ORM\Column(length: 20, options: ['default' => self::STATUS_PENDING])]
    private string $status = self::STATUS_PENDING;

    #[ORM\Column(length: 500, nullable: true)]
    private ?string $message = null;

    #[ORM\Column(name: 'sent_at', type: 'datetime', nullable: true)]
    private ?\DateTimeInterface $sentAt = null;

    #[ORM\Column(name: 'replied_at', type: 'datetime', nullable: true)]
    private ?\DateTimeInterface $repliedAt = null;

    public function __construct()
    {
        $this->sentAt = new \DateTime();
    }

    public function getId(): ?int { return $this->id; }

    public function getTeam(): ?Team { return $this->team; }
    public function setTeam(?Team $t): self { $this->team = $t; return $this; }

    public function getPlayer(): ?Player { return $this->player; }
    public function setPlayer(?Player $p): self { $this->player = $p; return $this; }

    public function getStatus(): string { return $this->status; }
    public function setStatus(string $s): self
    {
        $this->status = $s;
        if ($s !== self::STATUS_PENDING) $this->repliedAt = new \DateTime();
        return $this;
    }

    public function getMessage(): ?string { return $this->message; }
    public function setMessage(?string $m): self { $this->message = $m; return $this; }

    public function getSentAt(): ?\DateTimeInterface { return $this->sentAt; }
    public function setSentAt(?\DateTimeInterface $d): self { $this->sentAt = $d; return $this; }

    public function getRepliedAt(): ?\DateTimeInterface { return $this->repliedAt; }
    public function setRepliedAt(?\DateTimeInterface $d): self { $this->repliedAt = $d; return $this; }

    public function isPending(): bool  { return $this->status === self::STATUS_PENDING; }
    public function isAccepted(): bool { return $this->status === self::STATUS_ACCEPTED; }
    public function isRefused(): bool  { return $this->status === self::STATUS_REFUSED; }
}
