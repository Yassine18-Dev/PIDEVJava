<?php

namespace App\Entity;

use App\Repository\InvitationRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Invitation — Capitaine → Joueur
 *
 * ALIGNÉ avec javadb (mêmes colonnes que Java)
 */
#[ORM\Entity(repositoryClass: InvitationRepository::class)]
#[ORM\Table(name: 'invitation')]
class Invitation
{
    public const STATUS_PENDING  = 'PENDING';
    public const STATUS_ACCEPTED = 'ACCEPTED';
    public const STATUS_REFUSED  = 'REFUSED';

    public const TYPE_INVITATION   = 'CAPTAIN_TO_PLAYER';
    public const TYPE_CANDIDATURE  = 'PLAYER_TO_TEAM';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'invitations', targetEntity: Team::class)]
    #[ORM\JoinColumn(name: 'team_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private ?Team $team = null;

    #[ORM\ManyToOne(inversedBy: 'invitations', targetEntity: Player::class)]
    #[ORM\JoinColumn(name: 'player_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private ?Player $player = null;

    // sent_by = qui a envoyé l'invitation (le capitaine ou le joueur)
    #[ORM\Column(name: 'sent_by', type: 'integer')]
    private int $sentBy = 0;

    #[ORM\Column(length: 20, options: ['default' => self::STATUS_PENDING])]
    private string $status = self::STATUS_PENDING;

    #[ORM\Column(length: 500, nullable: true)]
    private ?string $message = null;

    #[ORM\Column(name: 'sent_at', type: 'datetime', nullable: true)]
    private ?\DateTimeInterface $sentAt = null;

    #[ORM\Column(name: 'replied_at', type: 'datetime', nullable: true)]
    private ?\DateTimeInterface $repliedAt = null;

    #[ORM\Column(name: 'expires_at', type: 'datetime', nullable: true)]
    private ?\DateTimeInterface $expiresAt = null;

    // Colonnes Symfony (alias de sent_by pour compatibilité Doctrine)
    #[ORM\ManyToOne(targetEntity: Player::class)]
    #[ORM\JoinColumn(name: 'invited_by_id', referencedColumnName: 'id', nullable: true, onDelete: 'CASCADE')]
    private ?Player $invitedBy = null;

    #[ORM\Column(name: 'created_at', type: 'datetime', nullable: true)]
    private ?\DateTimeInterface $createdAt = null;

    #[ORM\Column(length: 20, nullable: true, options: ['default' => self::TYPE_INVITATION])]
    private ?string $type = self::TYPE_INVITATION;

    public function __construct()
    {
        $this->sentAt = new \DateTime();
        $this->createdAt = new \DateTime();
        $this->expiresAt = (new \DateTime())->modify('+7 days');
    }

    // ============================================================
    // GETTERS / SETTERS
    // ============================================================
    public function getId(): ?int { return $this->id; }

    public function getTeam(): ?Team { return $this->team; }
    public function setTeam(?Team $t): self { $this->team = $t; return $this; }

    public function getPlayer(): ?Player { return $this->player; }
    public function setPlayer(?Player $p): self { $this->player = $p; return $this; }

    public function getSentBy(): int { return $this->sentBy; }
    public function setSentBy(int $id): self { $this->sentBy = $id; return $this; }

    public function getInvitedBy(): ?Player { return $this->invitedBy; }
    public function setInvitedBy(?Player $p): self
    {
        $this->invitedBy = $p;
        if ($p) $this->sentBy = $p->getId();
        return $this;
    }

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

    public function getExpiresAt(): ?\DateTimeInterface { return $this->expiresAt; }
    public function setExpiresAt(?\DateTimeInterface $d): self { $this->expiresAt = $d; return $this; }

    public function getCreatedAt(): ?\DateTimeInterface { return $this->createdAt; }
    public function setCreatedAt(?\DateTimeInterface $d): self { $this->createdAt = $d; return $this; }

    public function getType(): ?string { return $this->type; }
    public function setType(?string $t): self { $this->type = $t; return $this; }

    // ============================================================
    // MÉTIERS
    // ============================================================
    public function isPending(): bool  { return $this->status === self::STATUS_PENDING; }
    public function isAccepted(): bool { return $this->status === self::STATUS_ACCEPTED; }
    public function isRefused(): bool  { return $this->status === self::STATUS_REFUSED; }

    public function isExpired(): bool
    {
        return $this->expiresAt !== null && $this->expiresAt->getTimestamp() <= time();
    }
}
