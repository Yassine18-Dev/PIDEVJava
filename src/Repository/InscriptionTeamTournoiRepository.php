<?php
namespace App\Repository;

use App\Entity\InscriptionTeamTournoi;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class InscriptionTeamTournoiRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry) { parent::__construct($registry, InscriptionTeamTournoi::class); }
}
