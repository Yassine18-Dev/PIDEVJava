<?php

namespace App\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Annotation\Route;

/**
 * SecurityController — Login / Logout SIMPLE
 * 
 * Pas de form_login Symfony classique : on gère nous-mêmes
 * pour rester simple et compatible avec SHA-256 (convention collab).
 */
class SecurityController extends AbstractController
{
    #[Route('/', name: 'home')]
    public function home(SessionInterface $session): Response
    {
        if ($session->get('user_id')) {
            return $this->redirectToRoute('profile');
        }
        return $this->redirectToRoute('login');
    }

    #[Route('/login', name: 'login', methods: ['GET', 'POST'])]
    public function login(
        Request $request,
        EntityManagerInterface $em,
        SessionInterface $session
    ): Response {
        $error = null;

        if ($request->isMethod('POST')) {
            $email = trim((string) $request->request->get('email', ''));
            $password = (string) $request->request->get('password', '');

            $user = $em->getRepository(User::class)->findOneBy(['email' => $email]);

            if (!$user) {
                $error = 'Email ou mot de passe incorrect.';
            } elseif ($user->isBlocked()) {
                $error = 'Compte bloqué. Contactez un admin.';
            } elseif (!$user->verifyPassword($password)) {
                $error = 'Email ou mot de passe incorrect.';
                $user->setFailedAttempts($user->getFailedAttempts() + 1);
                $em->flush();
            } else {
                // Login réussi
                $session->set('user_id', $user->getId());
                $session->set('user_email', $user->getEmail());
                $session->set('user_username', $user->getUsername());
                $session->set('user_role', $user->getRoleType());

                $user->setFailedAttempts(0);
                $em->flush();

                return $this->redirectToRoute('profile');
            }
        }

        return $this->render('security/login.html.twig', ['error' => $error]);
    }

    #[Route('/register', name: 'register', methods: ['GET', 'POST'])]
    public function register(
        Request $request,
        EntityManagerInterface $em,
        SessionInterface $session
    ): Response {
        $error = null;

        if ($request->isMethod('POST')) {
            $email    = trim((string) $request->request->get('email', ''));
            $username = trim((string) $request->request->get('username', ''));
            $password = (string) $request->request->get('password', '');
            $game     = (string) $request->request->get('game', 'lol');

            // Validations basiques
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'Email invalide.';
            } elseif (strlen($username) < 3 || strlen($username) > 50) {
                $error = 'Username doit avoir entre 3 et 50 caractères.';
            } elseif (strlen($password) < 4) {
                $error = 'Mot de passe trop court (min 4 caractères).';
            } elseif ($em->getRepository(User::class)->findOneBy(['email' => $email])) {
                $error = 'Cet email est déjà utilisé.';
            } else {
                // Créer le User
                $user = new User();
                $user->setEmail($email);
                $user->setUsername($username);
                $user->setPassword(User::hashPassword($password));
                $user->setRoleType(User::ROLE_PLAYER);
                $user->setStatus(User::STATUS_ACTIVE);
                $em->persist($user);
                $em->flush();

                // Créer le Player lié
                $player = new \App\Entity\Player();
                $player->setUser($user);
                $player->setUsername($username);
                $player->setEmail($email);
                $player->setPassword(User::hashPassword($password));
                $player->setGame($game);
                $player->setRank('Unranked');
                $player->setLeaguePoints(0);
                $em->persist($player);
                $em->flush();

                // Auto-login
                $session->set('user_id', $user->getId());
                $session->set('user_email', $user->getEmail());
                $session->set('user_username', $user->getUsername());
                $session->set('user_role', $user->getRoleType());

                $this->addFlash('success', "Bienvenue $username !");
                return $this->redirectToRoute('profile');
            }
        }

        return $this->render('security/register.html.twig', ['error' => $error]);
    }

    #[Route('/logout', name: 'logout')]
    public function logout(SessionInterface $session): Response
    {
        $session->invalidate();
        return $this->redirectToRoute('login');
    }
}
