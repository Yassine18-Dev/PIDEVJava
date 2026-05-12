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
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Annotation\Route;

class TeamController extends AbstractController
{
    /**
     * Liste des équipes (publique)
     */
    #[Route('/teams', name: 'team_list')]
    public function list(EntityManagerInterface $em, SessionInterface $session): Response
    {
        $teams = $em->getRepository(Team::class)->findBy([], ['powerScore' => 'DESC']);

        return $this->render('team/list.html.twig', [
            'teams' => $teams,
        ]);
    }

    /**
     * Détail d'une équipe
     */
    #[Route('/team/{id}', name: 'team_show', requirements: ['id' => '\d+'])]
    public function show(
        int $id,
        EntityManagerInterface $em,
        SessionInterface $session
    ): Response {
        $team = $em->getRepository(Team::class)->find($id);
        if (!$team) throw $this->createNotFoundException();

        $userId = $session->get('user_id');
        $user = $userId ? $em->getRepository(User::class)->find($userId) : null;
        $currentPlayer = $user?->getPlayer();

        // Le user actuel peut-il postuler ?
        $canApply = false;
        $hasPendingRequest = false;
        if ($currentPlayer && !$currentPlayer->getTeam() && $team->hasAvailableSlot()
            && $currentPlayer->getGame() === $team->getGame()) {
            // Vérifier qu'il n'a pas déjà une demande en attente
            $existing = $em->getRepository(TeamRequest::class)->findOneBy([
                'team' => $team, 'player' => $currentPlayer, 'status' => TeamRequest::STATUS_PENDING,
            ]);
            $hasPendingRequest = $existing !== null;
            $canApply = !$hasPendingRequest;
        }

        return $this->render('team/show.html.twig', [
            'team' => $team,
            'currentPlayer' => $currentPlayer,
            'canApply' => $canApply,
            'hasPendingRequest' => $hasPendingRequest,
        ]);
    }

    /**
     * Créer une équipe (réservé aux joueurs sans équipe)
     */
    #[Route('/team/new', name: 'team_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $em,
        SessionInterface $session
    ): Response {
        $userId = $session->get('user_id');
        if (!$userId) return $this->redirectToRoute('login');

        $user = $em->getRepository(User::class)->find($userId);
        $player = $user?->getPlayer();
        if (!$player) return $this->redirectToRoute('login');

        if ($player->getTeam()) {
            $this->addFlash('error', 'Tu es déjà dans une équipe.');
            return $this->redirectToRoute('profile');
        }

        if ($request->isMethod('POST')) {
            $name = trim((string) $request->request->get('name', ''));
            $game = (string) $request->request->get('game', 'lol');
            $maxPlayers = max(2, min(10, (int) $request->request->get('max_players', 5)));

            if (strlen($name) < 3 || strlen($name) > 100) {
                $this->addFlash('error', 'Le nom doit avoir entre 3 et 100 caractères.');
            } else {
                $team = new Team();
                $team->setName($name);
                $team->setGame($game);
                $team->setMaxPlayers($maxPlayers);
                $team->setCurrentPlayers(1);
                $team->setPowerScore($player->getLeaguePoints() ?? 0);
                $team->setCaptainId(null); // sera mis après flush
                $team->setOwner($user);
                $em->persist($team);
                $em->flush();

                // Lier le créateur comme capitaine
                $team->setCaptainId($player->getId());
                $player->setTeam($team);

                // Promouvoir le user en CAPTAIN
                $user->setRoleType(User::ROLE_CAPTAIN);
                $session->set('user_role', User::ROLE_CAPTAIN);

                $em->flush();

                $this->addFlash('success', "✅ Équipe '$name' créée ! Tu es maintenant capitaine.");
                return $this->redirectToRoute('team_show', ['id' => $team->getId()]);
            }
        }

        return $this->render('team/new.html.twig');
    }

    /**
     * Modifier une équipe (capitaine uniquement)
     */
    #[Route('/team/{id}/edit', name: 'team_edit', methods: ['GET', 'POST'])]
    public function edit(
        int $id,
        Request $request,
        EntityManagerInterface $em,
        SessionInterface $session
    ): Response {
        $userId = $session->get('user_id');
        if (!$userId) return $this->redirectToRoute('login');

        $team = $em->getRepository(Team::class)->find($id);
        if (!$team) throw $this->createNotFoundException();

        $user = $em->getRepository(User::class)->find($userId);
        $player = $user?->getPlayer();

        if (!$player || !$team->isCaptain($player->getId())) {
            throw $this->createAccessDeniedException('Seul le capitaine peut modifier.');
        }

        if ($request->isMethod('POST')) {
            $name = trim((string) $request->request->get('name', $team->getName()));
            $maxPlayers = (int) $request->request->get('max_players', $team->getMaxPlayers());
            $webhook = trim((string) $request->request->get('discord_webhook_url', ''));

            if ($maxPlayers < $team->getCurrentPlayers()) {
                $this->addFlash('error', "Tu ne peux pas réduire en-dessous du nombre actuel de joueurs ({$team->getCurrentPlayers()}).");
            } else {
                $team->setName($name);
                $team->setMaxPlayers($maxPlayers);
                $team->setDiscordWebhookUrl($webhook ?: null);
                $team->setUpdatedAt(new \DateTime());
                $em->flush();

                $this->addFlash('success', '✅ Équipe mise à jour.');
                return $this->redirectToRoute('team_show', ['id' => $team->getId()]);
            }
        }

        return $this->render('team/edit.html.twig', ['team' => $team]);
    }

    /**
     * Vue capitaine : gérer l'équipe + invitations + demandes
     */
    #[Route('/my-team', name: 'my_team')]
    public function myTeam(
        EntityManagerInterface $em,
        SessionInterface $session
    ): Response {
        $userId = $session->get('user_id');
        if (!$userId) return $this->redirectToRoute('login');

        $user = $em->getRepository(User::class)->find($userId);
        $player = $user?->getPlayer();
        if (!$player || !$player->getTeam()) {
            return $this->redirectToRoute('team_list');
        }

        $team = $player->getTeam();
        $isCaptain = $team->isCaptain($player->getId());

        // Joueurs libres pour invitation
        $freePlayers = [];
        $pendingRequests = [];
        $pendingInvitations = [];

        if ($isCaptain) {
            $conn = $em->getConnection();
            $rows = $conn->fetchAllAssociative(
                "SELECT p.* FROM player p
                 WHERE p.team_id IS NULL AND p.game = :game
                 ORDER BY p.league_points DESC LIMIT 20",
                ['game' => $team->getGame()]
            );
            foreach ($rows as $row) {
                $fp = $em->getRepository(Player::class)->find($row['id']);
                if ($fp) $freePlayers[] = $fp;
            }

            $pendingRequests = $em->getRepository(TeamRequest::class)->findBy([
                'team' => $team, 'status' => TeamRequest::STATUS_PENDING,
            ]);
            $pendingInvitations = $em->getRepository(Invitation::class)->findBy([
                'team' => $team, 'status' => Invitation::STATUS_PENDING,
            ]);
        }

        return $this->render('team/my_team.html.twig', [
            'team' => $team,
            'player' => $player,
            'isCaptain' => $isCaptain,
            'freePlayers' => $freePlayers,
            'pendingRequests' => $pendingRequests,
            'pendingInvitations' => $pendingInvitations,
        ]);
    }

    /**
     * Le capitaine invite un joueur
     */
    #[Route('/team/{teamId}/invite/{playerId}', name: 'team_invite_player', methods: ['POST'])]
    public function invitePlayer(
        int $teamId,
        int $playerId,
        Request $request,
        EntityManagerInterface $em,
        SessionInterface $session,
        DiscordNotificationService $discord
    ): Response {
        $userId = $session->get('user_id');
        if (!$userId) return $this->redirectToRoute('login');

        $team = $em->getRepository(Team::class)->find($teamId);
        $targetPlayer = $em->getRepository(Player::class)->find($playerId);
        if (!$team || !$targetPlayer) throw $this->createNotFoundException();

        $user = $em->getRepository(User::class)->find($userId);
        $captain = $user?->getPlayer();

        if (!$captain || !$team->isCaptain($captain->getId())) {
            throw $this->createAccessDeniedException();
        }

        // Règles métier (équivalent Java)
        if ($team->isFull()) {
            $this->addFlash('error', '⚠ Équipe pleine.');
            return $this->redirectToRoute('my_team');
        }
        if ($targetPlayer->getTeam()) {
            $this->addFlash('error', '⚠ Ce joueur est déjà dans une équipe.');
            return $this->redirectToRoute('my_team');
        }
        if ($targetPlayer->getGame() !== $team->getGame()) {
            $this->addFlash('error', '⚠ Jeux incompatibles (' . $targetPlayer->getGame() . ' vs ' . $team->getGame() . ').');
            return $this->redirectToRoute('my_team');
        }

        // Pas de doublon pending
        $existing = $em->getRepository(Invitation::class)->findOneBy([
            'team' => $team, 'player' => $targetPlayer, 'status' => Invitation::STATUS_PENDING,
        ]);
        if ($existing) {
            $this->addFlash('error', '⚠ Une invitation est déjà en attente.');
            return $this->redirectToRoute('my_team');
        }

        $invitation = new Invitation();
        $invitation->setTeam($team);
        $invitation->setPlayer($targetPlayer);
        $invitation->setSentBy($captain->getId());
        $invitation->setInvitedBy($captain);
        $invitation->setMessage((string) $request->request->get('message', "Rejoins {$team->getName()} !"));
        $invitation->setStatus(Invitation::STATUS_PENDING);
        $invitation->setType(Invitation::TYPE_INVITATION);

        $em->persist($invitation);
        $em->flush();

        $this->addFlash('success', "✅ Invitation envoyée à {$targetPlayer->getUsername()}.");
        return $this->redirectToRoute('my_team');
    }

    /**
     * Le capitaine retire un joueur de l'équipe
     */
    #[Route('/team/{teamId}/kick/{playerId}', name: 'team_kick', methods: ['POST'])]
    public function kickPlayer(
        int $teamId,
        int $playerId,
        EntityManagerInterface $em,
        SessionInterface $session,
        DiscordNotificationService $discord
    ): Response {
        $userId = $session->get('user_id');
        if (!$userId) return $this->redirectToRoute('login');

        $team = $em->getRepository(Team::class)->find($teamId);
        $target = $em->getRepository(Player::class)->find($playerId);
        if (!$team || !$target) throw $this->createNotFoundException();

        $user = $em->getRepository(User::class)->find($userId);
        $captain = $user?->getPlayer();
        if (!$captain || !$team->isCaptain($captain->getId())) {
            throw $this->createAccessDeniedException();
        }

        if ($target->getId() === $captain->getId()) {
            $this->addFlash('error', '⚠ Tu ne peux pas te kick toi-même.');
            return $this->redirectToRoute('my_team');
        }

        $target->setTeam(null);
        $team->setCurrentPlayers(max(0, $team->getCurrentPlayers() - 1));
        $em->flush();

        // Notif Discord
        $discord->notifyPlayerLeft($team, $target);

        $this->addFlash('success', "🚪 {$target->getUsername()} a été retiré de l'équipe.");
        return $this->redirectToRoute('my_team');
    }
}
