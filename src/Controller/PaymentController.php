<?php

namespace App\Controller;

use App\Entity\InscriptionTeamTournoi;
use App\Entity\Team;
use App\Entity\Tournoi;
use App\Service\StripePaymentService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/payment')]
class PaymentController extends AbstractController
{
    #[Route('/tournoi/{id}/{teamId}', name: 'payment_tournoi')]
    public function pay(
        Tournoi $tournoi,
        int $teamId,
        StripePaymentService $stripe,
        EntityManagerInterface $em
    ): RedirectResponse {

        $team = $em->getRepository(Team::class)->find($teamId);

        if (!$team) {
            throw $this->createNotFoundException('Team introuvable');
        }

        $session = $stripe->createSession(
            $tournoi,
            $teamId
        );

        return $this->redirect($session->url);
    }

    #[Route('/success', name: 'payment_success')]
    public function success(
        Request $request,
        StripePaymentService $stripe,
        EntityManagerInterface $em
    ): Response {

        $sid = $request->query->get('session_id');

        if (!$sid) {
            return new Response('Session Stripe manquante', 400);
        }

        $session = $stripe->retrieve($sid);

        if (strtolower((string) $session->payment_status) === 'paid') {

            $tournoiId = (int) ($session->metadata->tournoi_id ?? 0);
            $teamId = (int) ($session->metadata->user_id ?? 0);

            $tournoi = $em->getRepository(Tournoi::class)
                ->find($tournoiId);

            $team = $em->getRepository(Team::class)
                ->find($teamId);

            if ($tournoi && $team) {

                $existing = $em->getRepository(InscriptionTeamTournoi::class)
                    ->findOneBy([
                        'tournoi' => $tournoi,
                        'team' => $team
                    ]);

                if (!$existing) {

                    $inscription = new InscriptionTeamTournoi();

                    $inscription->setTournoi($tournoi);
                    $inscription->setTeam($team);

                    $inscription->setDateInscription(
                        date('Y-m-d H:i')
                    );

                    $inscription->setStatut('CONFIRMED');

                    $inscription->setMontant(
                        $tournoi->getPrixFinal()
                    );

                    $em->persist($inscription);

                    $tournoi->setCurrentParticipants(
                        $tournoi->getCurrentParticipants() + 1
                    );

                    $em->flush();
                }
            }
        }

        return $this->render('payment/success.html.twig', [
            'sessionId' => $sid
        ]);
    }

    #[Route('/cancel', name: 'payment_cancel')]
    public function cancel(): Response
    {
        return $this->render('payment/cancel.html.twig');
    }
}