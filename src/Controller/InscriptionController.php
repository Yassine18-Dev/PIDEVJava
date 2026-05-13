<?php
namespace App\Controller;

use App\Repository\InscriptionTeamTournoiRepository;
use App\Repository\InscriptionTournoiRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/inscriptions')]
class InscriptionController extends AbstractController
{
    #[Route('/', name: 'inscription_index')]
    public function index(InscriptionTeamTournoiRepository $teams, InscriptionTournoiRepository $users): Response
    {
        return $this->render('inscription/index.html.twig', [
            'teamInscriptions' => $teams->findBy([], ['dateInscription' => 'DESC']),
            'userInscriptions' => $users->findBy([], ['id' => 'DESC']),
        ]);
    }
}
