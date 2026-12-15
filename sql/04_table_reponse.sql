-- =====================================================================
--  QUIZ ARENA — 04 — Table `reponse`
-- ---------------------------------------------------------------------
--  À exécuter dans phpMyAdmin → base `quiz_arena` → onglet SQL.
--
--  POURQUOI CETTE TABLE ?
--  La table `partie` ne stocke qu'un score global. Pour afficher :
--      • la correction question par question (vert / rouge)
--      • le graphique en barres des résultats
--      • la statistique « question la plus ratée »
--  il faut savoir ce que le joueur a répondu à CHAQUE question.
--
--  AUCUNE PERTE DE DONNÉES : c'est une création, aucune table
--  existante n'est modifiée ni supprimée.
-- =====================================================================

SET NAMES utf8mb4;
USE quiz_arena;

CREATE TABLE IF NOT EXISTS `reponse` (
    `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_partie`      INT UNSIGNED NOT NULL,
    `id_question`    INT UNSIGNED NOT NULL,
    `id_proposition` INT UNSIGNED NULL COMMENT 'NULL = temps écoulé, sans réponse',
    `est_correcte`   TINYINT(1) NOT NULL DEFAULT 0,
    `temps_reponse_ms` INT UNSIGNED NULL,
    PRIMARY KEY (`id`),
    -- Une seule réponse par question dans une partie donnée
    UNIQUE KEY `uq_reponse_partie_question` (`id_partie`, `id_question`),
    KEY `idx_reponse_question` (`id_question`),
    CONSTRAINT `fk_reponse_partie`
        FOREIGN KEY (`id_partie`) REFERENCES `partie` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_reponse_question`
        FOREIGN KEY (`id_question`) REFERENCES `question` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_reponse_proposition`
        FOREIGN KEY (`id_proposition`) REFERENCES `proposition` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Réponses détaillées d''une partie';

-- Vérification : la table doit apparaître
SHOW TABLES LIKE 'reponse';
