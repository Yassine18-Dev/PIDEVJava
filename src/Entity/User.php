<?php

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * User — Entité Auth (compatible javadb + module Java)
 *
 * Structure identique à la table `user` créée par le module Auth du collègue.
 * Password : SHA-256 hex (compatible Java + collègue).
 *
 * Relation : 1 user ↔ 1 player (OneToOne)
 */
#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: 'user')]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    public const STATUS_ACTIVE    = 'ACTIVE';
    public const STATUS_SUSPENDED = 'SUSPENDED';
    public const STATUS_BANNED    = 'BANNED';

    public const ROLE_PLAYER  = 'PLAYER';
    public const ROLE_CAPTAIN = 'CAPTAIN';
    public const ROLE_ADMIN   = 'ADMIN';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(length: 180, unique: true)]
    private string $email = '';

    #[ORM\Column(type: 'text')]
    private string $roles = '["ROLE_USER"]';

    #[ORM\Column(length: 255)]
    private string $password = '';

    #[ORM\Column(length: 50)]
    private string $username = '';

    #[ORM\Column(name: 'role_type', length: 20)]
    private string $roleType = self::ROLE_PLAYER;

    #[ORM\Column(length: 20)]
    private string $status = self::STATUS_ACTIVE;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $bio = null;

    #[ORM\Column(name: 'favorite_game', length: 50, nullable: true)]
    private ?string $favoriteGame = null;

    #[ORM\Column(name: 'created_at', type: 'datetime')]
    private \DateTimeInterface $createdAt;

    // Champs du module Auth (collègue) - on les garde pour compat
    #[ORM\Column(name: 'failed_attempts', type: 'integer', options: ['default' => 0])]
    private int $failedAttempts = 0;

    #[ORM\Column(name: 'lock_level', type: 'integer', options: ['default' => 0])]
    private int $lockLevel = 0;

    #[ORM\Column(name: 'locked_until', type: 'datetime', nullable: true)]
    private ?\DateTimeInterface $lockedUntil = null;

    #[ORM\Column(type: 'boolean', options: ['default' => 0])]
    private bool $blocked = false;

    #[ORM\Column(name: 'reset_code', length: 10, nullable: true)]
    private ?string $resetCode = null;

    #[ORM\Column(name: 'reset_code_expire', type: 'datetime', nullable: true)]
    private ?\DateTimeInterface $resetCodeExpire = null;

    // Relation OneToOne avec Player
    #[ORM\OneToOne(mappedBy: 'user', targetEntity: Player::class, cascade: ['persist'])]
    private ?Player $player = null;

    public function __construct()
    {
        $this->createdAt = new \DateTime();
    }

    // ============================================================
    // SHA-256 (compatible collègue + Java)
    // ============================================================
    public static function hashPassword(string $plain): string
    {
        return hash('sha256', $plain);
    }

    public function verifyPassword(string $plain): bool
    {
        return hash_equals($this->password, hash('sha256', $plain));
    }

    // ============================================================
    // GETTERS / SETTERS
    // ============================================================
    public function getId(): ?int { return $this->id; }

    public function getEmail(): string { return $this->email; }
    public function setEmail(string $email): self { $this->email = $email; return $this; }

    public function getUsername(): string { return $this->username; }
    public function setUsername(string $username): self { $this->username = $username; return $this; }

    public function getPassword(): string { return $this->password; }
    public function setPassword(string $password): self { $this->password = $password; return $this; }

    public function getRoleType(): string { return $this->roleType; }
    public function setRoleType(string $roleType): self { $this->roleType = $roleType; return $this; }

    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): self { $this->status = $status; return $this; }

    public function getBio(): ?string { return $this->bio; }
    public function setBio(?string $bio): self { $this->bio = $bio; return $this; }

    public function getFavoriteGame(): ?string { return $this->favoriteGame; }
    public function setFavoriteGame(?string $g): self { $this->favoriteGame = $g; return $this; }

    public function getCreatedAt(): \DateTimeInterface { return $this->createdAt; }

    public function isBlocked(): bool { return $this->blocked; }
    public function setBlocked(bool $b): self { $this->blocked = $b; return $this; }

    public function getFailedAttempts(): int { return $this->failedAttempts; }
    public function setFailedAttempts(int $n): self { $this->failedAttempts = $n; return $this; }

    public function getPlayer(): ?Player { return $this->player; }
    public function setPlayer(?Player $player): self { $this->player = $player; return $this; }

    // ============================================================
    // INTERFACE Symfony Security
    // ============================================================
    public function getUserIdentifier(): string { return $this->email; }

    public function getRoles(): array
    {
        $roles = json_decode($this->roles, true) ?: ['ROLE_USER'];
        if ($this->roleType === self::ROLE_ADMIN)   $roles[] = 'ROLE_ADMIN';
        if ($this->roleType === self::ROLE_CAPTAIN) $roles[] = 'ROLE_CAPTAIN';
        return array_unique($roles);
    }

    public function setRoles(array $roles): self
    {
        $this->roles = json_encode($roles);
        return $this;
    }

    public function eraseCredentials(): void {}

    public function isCaptain(): bool { return $this->roleType === self::ROLE_CAPTAIN; }
    public function isAdmin(): bool   { return $this->roleType === self::ROLE_ADMIN; }
}
