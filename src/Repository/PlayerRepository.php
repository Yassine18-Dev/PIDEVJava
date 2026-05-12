<?php

namespace App\Repository;

use App\Entity\Player;
use App\Entity\Team;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class PlayerRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Player::class);
    }

    /**
     * Joueurs disponibles pour rejoindre une équipe
     */
    public function findAvailableForTeam(Team $team, string $q = '', int $limit = 20): array
    {
        $qb = $this->createQueryBuilder('p')
            ->where('p.team IS NULL')
            ->andWhere('p.game = :game')
            ->setParameter('game', $team->getGame())
            ->setMaxResults($limit)
            ->orderBy('p.leaguePoints', 'DESC');

        if ($q) {
            $qb->andWhere('p.username LIKE :q')
               ->setParameter('q', '%' . $q . '%');
        }
        return $qb->getQuery()->getResult();
    }
}
