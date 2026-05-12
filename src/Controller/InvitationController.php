<?php

namespace App\Controller;

use App\Entity\Invitation;
use App\Entity\Player;
use App\Entity\Team;
use App\Entity\TeamRequest;
use App\Entity\User;
use App\Service\DiscordNotificationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Annotation\Route;

/**
 * Gère les invitations (capitaine → joueur) ET les demandes (joueur → équipe)
 */
class InvitationController extends AbstractController
{
    /**
     * Vue : les invitations reçues par le joueur connecté
     */
    #[Route('/invitations', name: 'invitations_list')]
    public function list(
        EntityManagerInterface $em,
        SessionInterface $session
    ): Response {
        $userId = $session->get('user_id');
        if (!$userId) return $this->redirectToRoute('login');

        $user = $em->getRepository(User::class)->find($userId);
        $player = $user?->getPlayer();
        if (!$player) return $this->redirectToRoute('login');

        $invitations = $em->getRepository(Invitation::class)->findBy(
            ['player' => $player],
            ['sentAt' => 'DESC']
        );

        $myRequests = $em->getRepository(TeamRequest::class)->findBy(
            ['player' => $player],
            ['sentAt' => 'DESC']
        );

        return $this->render('invitation/list.html.twig', [
            'invitations' => $invitations,
            'myRequests'  => $myRequests,
            'player'      => $player,
        ]);
    }

    /**
     * Accepter une invitation (capitaine → joueur)
     * TRANSACTION ATOMIQUE équivalente au Java
     */
    #[Route('/invitation/{id}/accept', name: 'invitation_accept', methods: ['POST'])]
    public function accept(
        int $id,
        EntityManagerInterface $em,
        SessionInterface $session,
        DiscordNotificationService $discord
    ): Response {
        $userId = $session->get('user_id');
        if (!$userId) return $this->redirectToRoute('login');

        $inv = $em->getRepository(Invitation::class)->find($id);
        $user = $em->getRepository(User::class)->find($userId);
        $player = $user?->getPlayer();
        if (!$inv || !$player || $inv->getPlayer()->getId() !== $player->getId()) {
            throw $this->createAccessDeniedException();
        }

        if (!$inv->isPending()) {
            $this->addFlash('error', '⚠ Invitation déjà traitée.');
            return $this->redirectToRoute('invitations_list');
        }

        // Transaction atomique
        $em->beginTransaction();
        try {
            $team = $inv->getTeam();
            // Re-vérifier les règles métier
            if ($team->isFull()) {
                throw new \RuntimeException('Équipe pleine.');
            }
            if ($player->getTeam()) {
                throw new \RuntimeException('Tu es déjà dans une équipe.');
            }
            if ($player->getGame() !== $team->getGame()) {
                throw new \RuntimeException('Jeux incompatibles.');
            }

            // 1) Marquer cette invitation ACCEPTED
            $inv->setStatus(Invitation::STATUS_ACCEPTED);

            // 2) Lier le joueur à l'équipe
            $player->setTeam($team);
            $team->setCurrentPlayers($team->getCurrentPlayers() + 1);

            // 3) Refuser auto toutes les autres invitations pending de ce joueur
            $otherInvs = $em->getRepository(Invitation::class)->findBy([
                'player' => $player, 'status' => Invitation::STATUS_PENDING,
            ]);
            foreach ($otherInvs as $other) {
                if ($other->getId() !== $inv->getId()) {
                    $other->setStatus(Invitation::STATUS_REFUSED);
                }
            }

            // 4) Refuser auto toutes les demandes (team_request) pending de ce joueur
            $otherReqs = $em->getRepository(TeamRequest::class)->findBy([
                'player' => $player, 'status' => TeamRequest::STATUS_PENDING,
            ]);
            foreach ($otherReqs as $req) {
                $req->setStatus(TeamRequest::STATUS_REFUSED);
            }

            $em->flush();
            $em->commit();

            // Notif Discord (hors transaction)
            $discord->notifyPlayerJoined($team, $player);

            $this->addFlash('success', "🎉 Bienvenue dans {$team->getName()} !");
        } catch (\Throwable $e) {
            $em->rollback();
            $this->addFlash('error', '❌ ' . $e->getMessage());
        }

        return $this->redirectToRoute('profile');
    }

    /**
     * Refuser une invitation
     */
    #[Route('/invitation/{id}/refuse', name: 'invitation_refuse', methods: ['POST'])]
    public function refuse(
        int $id,
        EntityManagerInterface $em,
        SessionInterface $session
    ): Response {
        $userId = $session->get('user_id');
        if (!$userId) return $this->redirectToRoute('login');

        $inv = $em->getRepository(Invitation::class)->find($id);
        $user = $em->getRepository(User::class)->find($userId);
        $player = $user?->getPlayer();

        if (!$inv || !$player || $inv->getPlayer()->getId() !== $player->getId()) {
            throw $this->createAccessDeniedException();
        }

        $inv->setStatus(Invitation::STATUS_REFUSED);
        $em->flush();

        $this->addFlash('info', '❌ Invitation refusée.');
        return $this->redirectToRoute('invitations_list');
    }

    // ============================================================
    // DEMANDES JOUEUR → ÉQUIPE
    // ============================================================

    /**
     * Le joueur envoie une demande à une équipe
     */
    #[Route('/team/{teamId}/request', name: 'team_request_send', methods: ['POST'])]
    public function sendRequest(
        int $teamId,
        EntityManagerInterface $em,
        SessionInterface $session
    ): Response {
        $userId = $session->get('user_id');
        if (!$userId) return $this->redirectToRoute('login');

        $team = $em->getRepository(Team::class)->find($teamId);
        $user = $em->getRepository(User::class)->find($userId);
        $player = $user?->getPlayer();

        if (!$team || !$player) throw $this->createNotFoundException();
        if ($player->getTeam()) {
            $this->addFlash('error', '⚠ Tu es déjà dans une équipe.');
            return $this->redirectToRoute('team_show', ['id' => $teamId]);
        }
        if ($team->isFull()) {
            $this->addFlash('error', '⚠ Équipe pleine.');
            return $this->redirectToRoute('team_show', ['id' => $teamId]);
        }
        if ($player->getGame() !== $team->getGame()) {
            $this->addFlash('error', '⚠ Jeux incompatibles.');
            return $this->redirectToRoute('team_show', ['id' => $teamId]);
        }

        // Pas de doublon
        $existing = $em->getRepository(TeamRequest::class)->findOneBy([
            'team' => $team, 'player' => $player, 'status' => TeamRequest::STATUS_PENDING,
        ]);
        if ($existing) {
            $this->addFlash('error', '⚠ Tu as déjà une demande en attente.');
            return $this->redirectToRoute('team_show', ['id' => $teamId]);
        }

        $req = new TeamRequest();
        $req->setTeam($team);
        $req->setPlayer($player);
        $req->setMessage("Bonjour, je veux rejoindre {$team->getName()} !");
        $em->persist($req);
        $em->flush();

        $this->addFlash('success', "✅ Demande envoyée à {$team->getName()}.");
        return $this->redirectToRoute('team_show', ['id' => $teamId]);
    }

    /**
     * Le capitaine accepte une demande
     */
    #[Route('/team-request/{id}/accept', name: 'team_request_accept', methods: ['POST'])]
    public function acceptRequest(
        int $id,
        EntityManagerInterface $em,
        SessionInterface $session,
        DiscordNotificationService $discord
    ): Response {
        $userId = $session->get('user_id');
        if (!$userId) return $this->redirectToRoute('login');

        $req = $em->getRepository(TeamRequest::class)->find($id);
        $user = $em->getRepository(User::class)->find($userId);
        $captain = $user?->getPlayer();

        if (!$req || !$captain || !$req->getTeam()->isCaptain($captain->getId())) {
            throw $this->createAccessDeniedException();
        }

        $em->beginTransaction();
        try {
            $team = $req->getTeam();
            $applicant = $req->getPlayer();

            if ($team->isFull()) throw new \RuntimeException('Équipe pleine.');
            if ($applicant->getTeam()) throw new \RuntimeException('Le joueur est déjà dans une équipe.');

            $req->setStatus(TeamRequest::STATUS_ACCEPTED);
            $applicant->setTeam($team);
            $team->setCurrentPlayers($team->getCurrentPlayers() + 1);

            // Refuser les autres demandes/invitations pending
            $others = $em->getRepository(TeamRequest::class)->findBy([
                'player' => $applicant, 'status' => TeamRequest::STATUS_PENDING,
            ]);
            foreach ($others as $o) {
                if ($o->getId() !== $req->getId()) $o->setStatus(TeamRequest::STATUS_REFUSED);
            }

            $em->flush();
            $em->commit();

            $discord->notifyPlayerJoined($team, $applicant);
            $this->addFlash('success', "✅ {$applicant->getUsername()} a rejoint l'équipe.");
        } catch (\Throwable $e) {
            $em->rollback();
            $this->addFlash('error', '❌ ' . $e->getMessage());
        }

        return $this->redirectToRoute('my_team');
    }

    /**
     * Le capitaine refuse une demande
     */
    #[Route('/team-request/{id}/refuse', name: 'team_request_refuse', methods: ['POST'])]
    public function refuseRequest(
        int $id,
        EntityManagerInterface $em,
        SessionInterface $session
    ): Response {
        $userId = $session->get('user_id');
        if (!$userId) return $this->redirectToRoute('login');

        $req = $em->getRepository(TeamRequest::class)->find($id);
        $user = $em->getRepository(User::class)->find($userId);
        $captain = $user?->getPlayer();

        if (!$req || !$captain || !$req->getTeam()->isCaptain($captain->getId())) {
            throw $this->createAccessDeniedException();
        }

        $req->setStatus(TeamRequest::STATUS_REFUSED);
        $em->flush();

        $this->addFlash('info', '❌ Demande refusée.');
        return $this->redirectToRoute('my_team');
    }
}
