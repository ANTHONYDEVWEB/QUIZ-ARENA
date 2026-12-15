-- =====================================================================
--  QUIZ ARENA — 05 — Rôle administrateur
-- ---------------------------------------------------------------------
--  À exécuter dans phpMyAdmin → base `quiz_arena` → onglet SQL.
--
--  Ajoute une colonne `role` à la table utilisateur :
--      'joueur' (par défaut) ou 'admin'
--
--  Aucune perte de données : les comptes existants deviennent 'joueur',
--  puis on promeut UN compte en administrateur.
-- =====================================================================

SET NAMES utf8mb4;
USE quiz_arena;

ALTER TABLE `utilisateur`
    ADD COLUMN `role` ENUM('joueur','admin') NOT NULL DEFAULT 'joueur'
    AFTER `mot_de_passe_hash`;

-- ---------------------------------------------------------------------
--  Promotion du compte administrateur.
--  ⚠️ Remplace 'alex' par TON pseudo si tu utilises un autre compte.
-- ---------------------------------------------------------------------
UPDATE `utilisateur` SET `role` = 'admin' WHERE `pseudo` = 'alex';

-- Vérification : la ligne du compte promu doit afficher 'admin'
SELECT id, pseudo, role, date_creation FROM utilisateur ORDER BY id;
