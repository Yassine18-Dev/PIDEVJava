<?php

namespace App\Controller;

use App\Repository\GameMatchRepository;
use App\Repository\TeamRepository;
use App\Repository\TournoiRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class DashboardController extends AbstractController
{
    #[Route('/', name: 'app_dashboard')]
    public function index(
        TournoiRepository $tournoiRepository,
        GameMatchRepository $matchRepository,
        TeamRepository $teamRepository
    ): Response {
        $tournois = $tournoiRepository->findAll();
        $matchs = $matchRepository->findAll();
        $teams = $teamRepository->findAll();

        $today = date('Y-m-d');

        $prochainsMatchs = array_filter($matchs, function ($match) use ($today) {
            return $match->getDateMatch() >= $today;
        });

        usort($prochainsMatchs, function ($a, $b) {
            return strcmp($a->getDateMatch() . ' ' . $a->getHeureMatch(), $b->getDateMatch() . ' ' . $b->getHeureMatch());
        });

        $prochainsTournois = array_filter($tournois, function ($tournoi) use ($today) {
            return $tournoi->getDateDebut() >= $today;
        });

        usort($prochainsTournois, function ($a, $b) {
            return strcmp($a->getDateDebut(), $b->getDateDebut());
        });

       return $this->render('base/dashboard.html.twig', [
            'nbTournois' => count($tournois),
            'nbMatchs' => count($matchs),
            'nbTeams' => count($teams),
            'prochainsMatchs' => array_slice($prochainsMatchs, 0, 5),
            'prochainsTournois' => array_slice($prochainsTournois, 0, 5),
        ]);
    }
}