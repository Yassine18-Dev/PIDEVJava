-- ============================================================================
-- ARENAMIND — Compatibilité Symfony (VERSION 100% SAFE POUR JAVA)
-- ============================================================================
-- Ce script ajoute UNIQUEMENT des colonnes/tables :
--   - Toutes les colonnes ajoutées sont NULLABLE
--   - AUCUNE modification de colonne existante
--   - AUCUN MODIFY COLUMN qui rend une colonne obligatoire
--   - Trigger automatique pour sync sent_by ↔ invited_by_id
--
-- ✅ ZÉRO impact sur le module Java
-- ✅ Symfony aura tout ce qu'il faut
--
-- Exécution :
--   1) phpMyAdmin → BDD `javadb`
--   2) Onglet SQL → Coller → Exécuter
-- ============================================================================

USE `javadb`;
SET FOREIGN_KEY_CHECKS = 0;

-- ============================================================================
-- ÉTAPE 1 — Compléter la table `player` (colonnes Symfony)
-- ============================================================================
-- Toutes NULLABLE → Java continue à fonctionner sans modification
ALTER TABLE `player`
  ADD COLUMN IF NOT EXISTS `nickname`           VARCHAR(80)  DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `avatar_name`        VARCHAR(255) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `name`               VARCHAR(255) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `photo`              VARCHAR(255) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `discord_id`         VARCHAR(64)  DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `discord_avatar`     VARCHAR(64)  DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `discord_linked_at`  DATETIME     DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `riot_puuid`         VARCHAR(120) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `riot_summoner_name` VARCHAR(255) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `riot_tier`          VARCHAR(50)  DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `riot_division`      VARCHAR(10)  DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `riot_lp`            INT          DEFAULT 0,
  ADD COLUMN IF NOT EXISTS `riot_linked_at`     DATETIME     DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `riot_region`        VARCHAR(20)  DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `riot_account_id`    VARCHAR(120) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `riot_rank`          VARCHAR(30)  DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `lol_rank`           VARCHAR(60)  DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `valo_rank`          VARCHAR(60)  DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `updated_at`         DATETIME     DEFAULT NULL;

-- Initialiser nickname = username pour les joueurs existants
UPDATE `player`
SET `nickname` = `username`
WHERE `nickname` IS NULL OR `nickname` = '';

-- ⚠️ ON NE MODIFIE PAS user_id (reste NULL si Java crée un player sans user)


-- ============================================================================
-- ÉTAPE 2 — Compléter la table `team` (colonnes Symfony)
-- ============================================================================
ALTER TABLE `team`
  ADD COLUMN IF NOT EXISTS `slug`        VARCHAR(140) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `owner_id`    INT          DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `updated_at`  DATETIME     DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `logo_name`   VARCHAR(255) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `banner_name` VARCHAR(255) DEFAULT NULL;

-- Index unique sur slug (sans contrainte pour pouvoir avoir NULL)
ALTER TABLE `team` ADD UNIQUE KEY IF NOT EXISTS `UNIQ_team_slug` (`slug`);

-- FK team.owner_id → user.id
ALTER TABLE `team`
  ADD CONSTRAINT `FK_team_owner`
    FOREIGN KEY (`owner_id`) REFERENCES `user`(`id`)
    ON DELETE SET NULL ON UPDATE CASCADE;

-- Générer un slug pour chaque équipe existante
UPDATE `team`
SET `slug` = LOWER(
    REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(
        `name`,
        ' ', '-'),
        '_', '-'),
        '''', ''),
        '"', ''),
        '.', ''),
        ',', ''),
        '/', '-')
)
WHERE `slug` IS NULL OR `slug` = '';

-- Lier owner_id → user du capitaine (via player.user_id)
UPDATE `team` t
INNER JOIN `player` p ON p.`id` = t.`captain_id`
SET t.`owner_id` = p.`user_id`
WHERE t.`captain_id` IS NOT NULL AND t.`owner_id` IS NULL AND p.`user_id` IS NOT NULL;


-- ============================================================================
-- ÉTAPE 3 — Compléter la table `invitation` (colonnes Symfony)
-- ============================================================================
ALTER TABLE `invitation`
  ADD COLUMN IF NOT EXISTS `invited_by_id` INT          DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `created_at`    DATETIME     DEFAULT CURRENT_TIMESTAMP,
  ADD COLUMN IF NOT EXISTS `type`          VARCHAR(20)  DEFAULT 'CAPTAIN_TO_PLAYER';

-- Copier sent_by → invited_by_id pour les invitations existantes
UPDATE `invitation`
SET `invited_by_id` = `sent_by`
WHERE `invited_by_id` IS NULL AND `sent_by` IS NOT NULL;

-- FK invited_by_id → player.id (NULLABLE pour pas casser Java)
ALTER TABLE `invitation`
  ADD CONSTRAINT `FK_inv_invitedby`
    FOREIGN KEY (`invited_by_id`) REFERENCES `player`(`id`)
    ON DELETE SET NULL ON UPDATE CASCADE;

-- ⚠️ ON NE MODIFIE PAS invited_by_id pour le rendre NOT NULL
-- → Java pourra continuer à créer des invitations sans renseigner cette colonne


-- ============================================================================
-- ÉTAPE 4 — TRIGGER MAGIQUE : sync auto sent_by ↔ invited_by_id
-- ============================================================================
-- Quand le Java crée une invitation avec seulement `sent_by`,
-- ce trigger remplit automatiquement `invited_by_id`.
-- → Symfony verra toujours l'invitation correctement liée.

DROP TRIGGER IF EXISTS `trg_invitation_sync_sentby`;

DELIMITER $$

CREATE TRIGGER `trg_invitation_sync_sentby`
BEFORE INSERT ON `invitation`
FOR EACH ROW
BEGIN
    -- Si sent_by est renseigné et invited_by_id est vide → on copie
    IF NEW.`sent_by` IS NOT NULL AND NEW.`invited_by_id` IS NULL THEN
        SET NEW.`invited_by_id` = NEW.`sent_by`;
    END IF;
    -- Inversement, si invited_by_id est renseigné et sent_by est vide
    IF NEW.`invited_by_id` IS NOT NULL AND (NEW.`sent_by` IS NULL OR NEW.`sent_by` = 0) THEN
        SET NEW.`sent_by` = NEW.`invited_by_id`;
    END IF;
END$$

DELIMITER ;


-- ============================================================================
-- ÉTAPE 5 — Tables Symfony additionnelles (sans impact)
-- ============================================================================
CREATE TABLE IF NOT EXISTS `messenger_messages` (
  `id`           BIGINT(20) NOT NULL AUTO_INCREMENT,
  `body`         LONGTEXT   NOT NULL,
  `headers`      LONGTEXT   NOT NULL,
  `queue_name`   VARCHAR(190) NOT NULL,
  `created_at`   DATETIME   NOT NULL,
  `available_at` DATETIME   NOT NULL,
  `delivered_at` DATETIME   DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- ============================================================================
-- VÉRIFICATIONS FINALES
-- ============================================================================
SET FOREIGN_KEY_CHECKS = 1;
COMMIT;

-- Compteurs
SELECT 'user'             AS tbl, COUNT(*) AS nb FROM `user`
UNION ALL SELECT 'player',                COUNT(*) FROM `player`
UNION ALL SELECT 'team',                  COUNT(*) FROM `team`
UNION ALL SELECT 'invitation',            COUNT(*) FROM `invitation`
UNION ALL SELECT 'teams_with_owner',      COUNT(*) FROM `team` WHERE `owner_id` IS NOT NULL
UNION ALL SELECT 'teams_with_slug',       COUNT(*) FROM `team` WHERE `slug` IS NOT NULL
UNION ALL SELECT 'players_with_nickname', COUNT(*) FROM `player` WHERE `nickname` IS NOT NULL AND `nickname` != '';

-- Vue détaillée
SELECT
  t.`id`,
  t.`name`,
  t.`slug`,
  t.`game`,
  t.`max_players`,
  t.`current_players`,
  u.`username` AS owner_username,
  u.`role_type` AS owner_role
FROM `team` t
LEFT JOIN `user` u ON u.`id` = t.`owner_id`;

-- Vérifier le trigger
SHOW TRIGGERS LIKE 'invitation';
