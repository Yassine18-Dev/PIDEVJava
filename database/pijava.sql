-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1
-- Généré le : mar. 12 mai 2026 à 20:11
-- Version du serveur : 10.4.32-MariaDB
-- Version de PHP : 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `pijava`
--

-- --------------------------------------------------------

--
-- Structure de la table `inscription_team_tournoi`
--

CREATE TABLE `inscription_team_tournoi` (
  `id` int(11) NOT NULL,
  `team_id` int(11) NOT NULL,
  `tournoi_id` int(11) NOT NULL,
  `date_inscription` timestamp NOT NULL DEFAULT current_timestamp(),
  `statut` varchar(30) DEFAULT 'INSCRIT',
  `montant` decimal(10,2) DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `inscription_team_tournoi`
--

INSERT INTO `inscription_team_tournoi` (`id`, `team_id`, `tournoi_id`, `date_inscription`, `statut`, `montant`) VALUES
(1, 3, 2, '2026-04-28 23:00:00', 'CONFIRMED', 20.00),
(2, 4, 2, '2026-04-28 23:00:00', 'CONFIRMED', 20.00),
(3, 1, 6, '2026-04-28 23:00:00', 'CONFIRMED', 10.00),
(4, 2, 6, '2026-04-28 23:00:00', 'CONFIRMED', 10.00),
(5, 3, 6, '2026-04-28 23:00:00', 'CONFIRMED', 10.00),
(6, 5, 2, '2026-04-28 23:00:00', 'CONFIRMED', 14.00);

-- --------------------------------------------------------

--
-- Structure de la table `inscription_tournoi`
--

CREATE TABLE `inscription_tournoi` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `tournoi_id` int(11) DEFAULT NULL,
  `stripe_session_id` varchar(255) DEFAULT NULL,
  `statut_paiement` varchar(50) DEFAULT NULL,
  `idUtilisateur` int(11) DEFAULT NULL,
  `idTournoi` int(11) DEFAULT NULL,
  `montant` decimal(10,2) DEFAULT 0.00,
  `dateInscription` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `inscription_tournoi`
--

INSERT INTO `inscription_tournoi` (`id`, `user_id`, `tournoi_id`, `stripe_session_id`, `statut_paiement`, `idUtilisateur`, `idTournoi`, `montant`, `dateInscription`) VALUES
(1, 1, 2, 'cs_test_a1hsuxkiXkkomlOV5KKVn0wmyLWB9inzRuNHcfVDkWlEyv9LeODZYUIggs', 'PAID', NULL, NULL, 0.00, NULL),
(2, NULL, NULL, NULL, NULL, 1, 2, 20.00, '2026-04-28');

-- --------------------------------------------------------

--
-- Structure de la table `matchs`
--

CREATE TABLE `matchs` (
  `id` int(11) NOT NULL,
  `equipe1` varchar(255) NOT NULL,
  `equipe2` varchar(255) NOT NULL,
  `dateMatch` varchar(100) NOT NULL,
  `heureMatch` varchar(10) DEFAULT NULL,
  `score` varchar(100) NOT NULL,
  `tournoi_id` int(11) DEFAULT NULL,
  `team1_id` int(11) DEFAULT NULL,
  `team2_id` int(11) DEFAULT NULL,
  `rappel_envoye` tinyint(1) DEFAULT 0,
  `etat` varchar(20) DEFAULT 'A_VENIR'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `matchs`
--

INSERT INTO `matchs` (`id`, `equipe1`, `equipe2`, `dateMatch`, `heureMatch`, `score`, `tournoi_id`, `team1_id`, `team2_id`, `rappel_envoye`, `etat`) VALUES
(4, 'Nova Esports', 'Shadow Clan', '2026-04-29', '14:55', '0-0', 2, 1, 2, 0, 'A_VENIR'),
(5, 'Nova Esports', 'Shadow Clan', '2026-05-07', '14:35', '0-0', 2, 1, 2, 1, 'A_VENIR'),
(6, 'Fire Legends', 'Shadow Clan', '2026-05-04', '12:00', '0-0', 2, 1, 2, 0, 'A_VENIR');

-- --------------------------------------------------------

--
-- Structure de la table `player`
--

CREATE TABLE `player` (
  `id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `game` varchar(20) NOT NULL,
  `rank` varchar(50) DEFAULT 'Unranked',
  `league_points` int(11) DEFAULT 0,
  `team_id` int(11) DEFAULT NULL,
  `registered_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `avatar` varchar(255) DEFAULT NULL,
  `vision` int(11) DEFAULT 50,
  `shooting` int(11) DEFAULT 50,
  `reflex` int(11) DEFAULT 50,
  `teamplay` int(11) DEFAULT 50,
  `communication` int(11) DEFAULT 50,
  `winrate` double DEFAULT 50,
  `kda` double DEFAULT 1,
  `mvp_count` int(11) DEFAULT 0,
  `riot_game_name` varchar(100) DEFAULT NULL,
  `riot_tag_line` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `player`
--

INSERT INTO `player` (`id`, `username`, `email`, `password`, `game`, `rank`, `league_points`, `team_id`, `registered_at`, `avatar`, `vision`, `shooting`, `reflex`, `teamplay`, `communication`, `winrate`, `kda`, `mvp_count`, `riot_game_name`, `riot_tag_line`) VALUES
(1, 'yassine', 'chedi.mastouri10@gmail.com', '123456', 'Valorant', 'Gold', 1200, 1, '2026-04-28 19:52:53', NULL, 50, 50, 50, 50, 50, 50, 1, 0, NULL, NULL),
(2, 'mehdi', 'chedi.mastouri09@gmail.com', '123456', 'CSGO', 'Silver', 800, 2, '2026-04-28 19:52:53', NULL, 50, 50, 50, 50, 50, 50, 1, 0, NULL, NULL),
(3, 'amine', 'amine@mail.com', '123456', 'League of Legends', 'Platinum', 2000, 3, '2026-04-28 19:52:53', NULL, 50, 50, 50, 50, 50, 50, 1, 0, NULL, NULL),
(4, 'sami', 'sami@mail.com', '123456', 'Fortnite', 'Bronze', 400, 4, '2026-04-28 19:52:53', NULL, 50, 50, 50, 50, 50, 50, 1, 0, NULL, NULL),
(5, 'karim', 'karim@mail.com', '123456', 'Valorant', 'Diamond', 2500, 1, '2026-04-28 19:52:53', NULL, 50, 50, 50, 50, 50, 50, 1, 0, NULL, NULL);

-- --------------------------------------------------------

--
-- Structure de la table `team`
--

CREATE TABLE `team` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `game` varchar(20) NOT NULL,
  `max_players` int(11) DEFAULT 5,
  `current_players` int(11) DEFAULT 0,
  `power_score` int(11) DEFAULT 0,
  `logo` varchar(255) DEFAULT NULL,
  `banner` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `captain_id` int(11) DEFAULT NULL,
  `discord_webhook_url` varchar(500) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `team`
--

INSERT INTO `team` (`id`, `name`, `game`, `max_players`, `current_players`, `power_score`, `logo`, `banner`, `created_at`, `captain_id`, `discord_webhook_url`) VALUES
(1, 'Nova Esports', 'Valorant', 5, 5, 85, NULL, NULL, '2026-04-28 19:52:19', NULL, NULL),
(2, 'Shadow Clan', 'CSGO', 5, 4, 72, NULL, NULL, '2026-04-28 19:52:19', NULL, NULL),
(3, 'Fire Legends', 'League of Legends', 5, 5, 91, NULL, NULL, '2026-04-28 19:52:19', NULL, NULL),
(4, 'Phantom Squad', 'Fortnite', 4, 3, 60, NULL, NULL, '2026-04-28 19:52:19', NULL, NULL),
(5, 'Cyber Wolves', 'Valorant', 5, 5, 88, NULL, NULL, '2026-04-28 19:52:19', NULL, NULL);

-- --------------------------------------------------------

--
-- Structure de la table `tournoi`
--

CREATE TABLE `tournoi` (
  `id` int(11) NOT NULL,
  `nom` varchar(255) NOT NULL,
  `lieu` varchar(255) NOT NULL,
  `dateDebut` varchar(100) NOT NULL,
  `dateFin` varchar(100) NOT NULL,
  `prix_inscription` decimal(10,2) NOT NULL DEFAULT 10.00,
  `max_participants` int(11) NOT NULL DEFAULT 10,
  `current_participants` int(11) NOT NULL DEFAULT 0,
  `discount_price` decimal(10,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `tournoi`
--

INSERT INTO `tournoi` (`id`, `nom`, `lieu`, `dateDebut`, `dateFin`, `prix_inscription`, `max_participants`, `current_participants`, `discount_price`) VALUES
(2, 'the best', 'soussa', '2026-04-30', '2026-05-30', 20.00, 3, 3, 14.00),
(3, 'the better', 'tunis', '2026-04-19', '2026-04-21', 10.00, 10, 0, NULL),
(4, 'yassine', 'bnzart', '2026-04-29', '2026-05-28', 30.00, 2, 0, NULL),
(6, 'mehdi', 'ben arous', '2026-04-30', '2026-12-12', 20.00, 4, 3, 10.00),
(7, 'open', 'tunis', '2026-04-30', '2026-05-03', 20.00, 8, 0, 15.00);

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `inscription_team_tournoi`
--
ALTER TABLE `inscription_team_tournoi`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_team_tournoi` (`team_id`,`tournoi_id`),
  ADD KEY `tournoi_id` (`tournoi_id`);

--
-- Index pour la table `inscription_tournoi`
--
ALTER TABLE `inscription_tournoi`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`,`tournoi_id`);

--
-- Index pour la table `matchs`
--
ALTER TABLE `matchs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_match_tournoi` (`tournoi_id`),
  ADD KEY `fk_match_team1` (`team1_id`),
  ADD KEY `fk_match_team2` (`team2_id`);

--
-- Index pour la table `player`
--
ALTER TABLE `player`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Index pour la table `team`
--
ALTER TABLE `team`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Index pour la table `tournoi`
--
ALTER TABLE `tournoi`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `inscription_team_tournoi`
--
ALTER TABLE `inscription_team_tournoi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT pour la table `inscription_tournoi`
--
ALTER TABLE `inscription_tournoi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT pour la table `matchs`
--
ALTER TABLE `matchs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT pour la table `player`
--
ALTER TABLE `player`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT pour la table `team`
--
ALTER TABLE `team`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT pour la table `tournoi`
--
ALTER TABLE `tournoi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `inscription_team_tournoi`
--
ALTER TABLE `inscription_team_tournoi`
  ADD CONSTRAINT `inscription_team_tournoi_ibfk_1` FOREIGN KEY (`team_id`) REFERENCES `team` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `inscription_team_tournoi_ibfk_2` FOREIGN KEY (`tournoi_id`) REFERENCES `tournoi` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `matchs`
--
ALTER TABLE `matchs`
  ADD CONSTRAINT `fk_match_team1` FOREIGN KEY (`team1_id`) REFERENCES `team` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_match_team2` FOREIGN KEY (`team2_id`) REFERENCES `team` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_match_tournoi` FOREIGN KEY (`tournoi_id`) REFERENCES `tournoi` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
