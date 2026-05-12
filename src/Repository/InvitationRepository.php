<?php

namespace App\Repository;

use App\Entity\Invitation;
use App\Entity\Team;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class InvitationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Invitation::class);
    }

    public function findPendingForTeam(Team $team): array
    {
        return $this->findBy([
            'team' => $team,
            'status' => Invitation::STATUS_PENDING
        ]);
    }
}
