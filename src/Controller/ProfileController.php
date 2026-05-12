<?php

namespace App\Controller;

use App\Entity\Invitation;
use App\Entity\Player;
use App\Entity\User;
use App\Service\AvatarService;
use App\Service\DataDragonService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Annotation\Route;

class ProfileController extends AbstractController
{
    #[Route('/profile', name: 'profile')]
    public function index(
        EntityManagerInterface $em,
        SessionInterface $session
    ): Response {
        $userId = $session->get('user_id');
        if (!$userId) return $this->redirectToRoute('login');

        $user = $em->getRepository(User::class)->find($userId);
        if (!$user || !$user->getPlayer()) {
            return $this->redirectToRoute('login');
        }

        $player = $user->getPlayer();
        $team   = $player->getTeam();

        // Compter les invitations en attente
        $pendingInvitations = $em->getRepository(Invitation::class)->count([
            'player' => $player,
            'status' => Invitation::STATUS_PENDING,
        ]);

        // Comparer aux joueurs du même rank (VS Rank Average)
        $rankComparison = $this->computeRankComparison($em, $player);

        return $this->render('profile/index.html.twig', [
            'user'               => $user,
            'player'             => $player,
            'team'               => $team,
            'pendingInvitations' => $pendingInvitations,
            'rankComparison'     => $rankComparison,
            'statsJson'          => json_encode($player->getStatsArray()),
        ]);
    }

    /**
     * Modifier le profil (username, email, stats, etc.)
     */
    #[Route('/profile/edit', name: 'profile_edit', methods: ['GET', 'POST'])]
    public function edit(
        Request $request,
        EntityManagerInterface $em,
        SessionInterface $session
    ): Response {
        $userId = $session->get('user_id');
        if (!$userId) return $this->redirectToRoute('login');

        $user   = $em->getRepository(User::class)->find($userId);
        $player = $user?->getPlayer();
        if (!$player) return $this->redirectToRoute('login');

        if ($request->isMethod('POST')) {
            $username = trim((string) $request->request->get('username', ''));
            $email    = trim((string) $request->request->get('email', ''));
            $game     = (string) $request->request->get('game', $player->getGame());
            $rank     = (string) $request->request->get('rank', $player->getRank());
            $lp       = (int) $request->request->get('league_points', 0);

            // Stats Spider Chart
            $player->setVision((int) $request->request->get('vision', 50));
            $player->setShooting((int) $request->request->get('shooting', 50));
            $player->setReflex((int) $request->request->get('reflex', 50));
            $player->setTeamplay((int) $request->request->get('teamplay', 50));
            $player->setCommunication((int) $request->request->get('communication', 50));

            $player->setGame($game);
            $player->setRank($rank);
            $player->setLeaguePoints($lp);

            // Sync username + email vers user
            if ($username && $username !== $user->getUsername()) {
                $user->setUsername($username);
                $player->setUsername($username);
            }
            if ($email && $email !== $user->getEmail()) {
                $user->setEmail($email);
                $player->setEmail($email);
            }

            $em->flush();

            $this->addFlash('success', '✅ Profil mis à jour !');
            return $this->redirectToRoute('profile');
        }

        return $this->render('profile/edit.html.twig', [
            'user'   => $user,
            'player' => $player,
        ]);
    }

    /**
     * Générer un nouvel avatar aléatoire (DiceBear)
     */
    #[Route('/profile/random-avatar', name: 'profile_random_avatar', methods: ['POST'])]
    public function randomAvatar(
        EntityManagerInterface $em,
        SessionInterface $session,
        AvatarService $avatarService
    ): JsonResponse {
        $userId = $session->get('user_id');
        if (!$userId) return new JsonResponse(['error' => 'Not authenticated'], 401);

        $user = $em->getRepository(User::class)->find($userId);
        $player = $user?->getPlayer();
        if (!$player) return new JsonResponse(['error' => 'No player'], 404);

        $url = $avatarService->generateRandomAvatarUrl();
        $player->setAvatar($url);
        $em->flush();

        return new JsonResponse(['avatar' => $url]);
    }

    /**
     * Sélection des champions/agents favoris
     */
    #[Route('/profile/champions', name: 'profile_champions', methods: ['GET'])]
    public function champions(
        EntityManagerInterface $em,
        SessionInterface $session,
        DataDragonService $dataDragon
    ): Response {
        $userId = $session->get('user_id');
        if (!$userId) return $this->redirectToRoute('login');

        $user = $em->getRepository(User::class)->find($userId);
        $player = $user?->getPlayer();
        if (!$player) return $this->redirectToRoute('login');

        $game = $player->getGame() ?? 'lol';
        $characters = $dataDragon->fetchByGame($game);
        $roles = $dataDragon->getRoles($game);
        $favorites = $player->getFavoriteChampionsList();

        return $this->render('profile/champions.html.twig', [
            'player'     => $player,
            'characters' => $characters,
            'roles'      => $roles,
            'favorites'  => $favorites,
            'game'       => $game,
        ]);
    }

    /**
     * Sauvegarder les favoris
     */
    #[Route('/profile/champions/save', name: 'profile_champions_save', methods: ['POST'])]
    public function saveChampions(
        Request $request,
        EntityManagerInterface $em,
        SessionInterface $session
    ): JsonResponse {
        $userId = $session->get('user_id');
        if (!$userId) return new JsonResponse(['error' => 'Not authenticated'], 401);

        $user = $em->getRepository(User::class)->find($userId);
        $player = $user?->getPlayer();
        if (!$player) return new JsonResponse(['error' => 'No player'], 404);

        $favorites = (array) $request->request->all('favorites');
        $favorites = array_slice($favorites, 0, 3);

        $player->setFavoriteChampions(implode(',', $favorites));
        $em->flush();

        return new JsonResponse(['saved' => count($favorites)]);
    }

    /**
     * Connecter Discord
     */
    #[Route('/profile/discord', name: 'profile_discord', methods: ['POST'])]
    public function connectDiscord(
        Request $request,
        EntityManagerInterface $em,
        SessionInterface $session,
        AvatarService $avatarService
    ): Response {
        $userId = $session->get('user_id');
        if (!$userId) return $this->redirectToRoute('login');

        $user = $em->getRepository(User::class)->find($userId);
        $player = $user?->getPlayer();
        if (!$player) return $this->redirectToRoute('login');

        $username = trim((string) $request->request->get('discord_username', ''));
        $tag = trim((string) $request->request->get('discord_tag', '0000'));
        $status = (string) $request->request->get('discord_status', 'ONLINE');
        $invite = trim((string) $request->request->get('discord_server_invite', ''));

        if (strlen($username) < 2 || strlen($username) > 32) {
            $this->addFlash('error', 'Username Discord invalide (2-32 chars)');
            return $this->redirectToRoute('profile');
        }

        $player->setDiscordUsername($username);
        $player->setDiscordTag($tag);
        $player->setDiscordAvatarUrl($avatarService->generateFromUsername($username));
        $player->setDiscordStatus($status);
        $player->setDiscordServerInvite($invite ?: null);
        $em->flush();

        $this->addFlash('success', "✅ Discord connecté : $username#$tag");
        return $this->redirectToRoute('profile');
    }

    /**
     * Calcule la comparaison du joueur à la moyenne de son rank
     */
    private function computeRankComparison(EntityManagerInterface $em, Player $player): ?array
    {
        $rank = $player->getRank();
        $game = $player->getGame();
        if (!$rank || !$game) return null;

        $conn = $em->getConnection();
        $sql = "SELECT AVG(league_points) AS avg_lp, COUNT(*) AS nb 
                FROM player 
                WHERE `rank` = :rank AND game = :game AND id <> :id";
        $row = $conn->fetchAssociative($sql, [
            'rank' => $rank,
            'game' => $game,
            'id'   => $player->getId(),
        ]);

        $avgLp = (float) ($row['avg_lp'] ?? 0);
        $nb = (int) ($row['nb'] ?? 0);
        $playerLp = $player->getLeaguePoints() ?? 0;

        if ($nb === 0 || $avgLp == 0) return [
            'playerLp' => $playerLp, 'avgLp' => 0, 'nb' => 0,
            'diffPercent' => 0, 'isAbove' => false, 'color' => '#888',
            'label' => 'Pas assez de joueurs du même rank pour comparer.',
        ];

        $diffPercent = (($playerLp - $avgLp) / $avgLp) * 100;
        $isAbove = $playerLp >= $avgLp;

        return [
            'playerLp'    => $playerLp,
            'avgLp'       => $avgLp,
            'nb'          => $nb,
            'diffPercent' => $diffPercent,
            'isAbove'     => $isAbove,
            'color'       => $isAbove ? '#3ba55d' : '#ed4245',
            'label'       => sprintf(
                '%+.0f%% %s la moyenne (%.0f LP, %d joueurs)',
                $diffPercent,
                $isAbove ? 'AU-DESSUS DE' : 'EN-DESSOUS DE',
                $avgLp,
                $nb
            ),
        ];
    }
}
