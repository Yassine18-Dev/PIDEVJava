<?php
namespace App\Entity;

use App\Repository\InscriptionTournoiRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: InscriptionTournoiRepository::class)]
#[ORM\Table(name: 'inscription_tournoi')]
#[ORM\UniqueConstraint(name: 'user_id', columns: ['user_id', 'tournoi_id'])]
class InscriptionTournoi
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(name: 'user_id', nullable: true)] private ?int $userId = null;
    #[ORM\ManyToOne(targetEntity: Tournoi::class)]
    #[ORM\JoinColumn(name: 'tournoi_id', nullable: true, onDelete: 'SET NULL')]
    private ?Tournoi $tournoi = null;
    #[ORM\Column(name: 'stripe_session_id', length: 255, nullable: true)] private ?string $stripeSessionId = null;
    #[ORM\Column(name: 'statut_paiement', length: 50, nullable: true)] private ?string $statutPaiement = null;
    #[ORM\Column(name: 'idUtilisateur', nullable: true)] private ?int $idUtilisateur = null;
    #[ORM\Column(name: 'idTournoi', nullable: true)] private ?int $idTournoi = null;
    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)] private string $montant = '0.00';
    #[ORM\Column(name: 'dateInscription', length: 50, nullable: true)] private ?string $dateInscription = null;

    public function getId(): ?int { return $this->id; }
    public function getUserId(): ?int { return $this->userId; } public function setUserId(?int $v): self { $this->userId = $v; return $this; }
    public function getTournoi(): ?Tournoi { return $this->tournoi; } public function setTournoi(?Tournoi $v): self { $this->tournoi = $v; return $this; }
    public function getStripeSessionId(): ?string { return $this->stripeSessionId; } public function setStripeSessionId(?string $v): self { $this->stripeSessionId = $v; return $this; }
    public function getStatutPaiement(): ?string { return $this->statutPaiement; } public function setStatutPaiement(?string $v): self { $this->statutPaiement = $v; return $this; }
    public function getIdUtilisateur(): ?int { return $this->idUtilisateur; } public function setIdUtilisateur(?int $v): self { $this->idUtilisateur = $v; return $this; }
    public function getIdTournoi(): ?int { return $this->idTournoi; } public function setIdTournoi(?int $v): self { $this->idTournoi = $v; return $this; }
    public function getMontant(): string { return $this->montant; } public function setMontant(string|float|int|null $v): self { $this->montant = number_format((float)($v ?? 0), 2, '.', ''); return $this; }
    public function getDateInscription(): ?string { return $this->dateInscription; } public function setDateInscription(?string $v): self { $this->dateInscription = $v; return $this; }
}
