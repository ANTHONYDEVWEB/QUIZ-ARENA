-- =====================================================================
--  QUIZ ARENA — Schéma relationnel pour drawSQL
-- ---------------------------------------------------------------------
--  IMPORT : drawSQL → « Import » → « SQL » → coller ce fichier.
--  (drawSQL lit les CREATE TABLE puis les ALTER TABLE ... FOREIGN KEY)
--
--  6 tables · 7 clés étrangères · 4 index métier
--  Base cible : MySQL 8 / MariaDB (WAMP)
-- =====================================================================

CREATE TABLE `utilisateur` (
  `id`                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `pseudo`             VARCHAR(20)  NOT NULL COMMENT 'Identifiant unique affiché',
  `mot_de_passe_hash`  VARCHAR(255) NOT NULL COMMENT 'Hash bcrypt (password_hash)',
  `role`               ENUM('joueur','admin') NOT NULL DEFAULT 'joueur',
  `date_creation`      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `derniere_connexion` DATETIME     NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_utilisateur_pseudo` (`pseudo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Comptes des joueurs et des administrateurs';

CREATE TABLE `quiz` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `titre`       VARCHAR(100) NOT NULL,
  `categorie`   VARCHAR(60)  NOT NULL COMMENT 'Nom de la catégorie (HTML & CSS, PHP…)',
  `description` VARCHAR(255) NULL,
  `difficulte`  TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '1 = facile, 2 = moyen, 3 = difficile',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_quiz_titre` (`titre`),
  KEY `idx_quiz_categorie` (`categorie`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Les 50 quiz, répartis en 10 catégories';

CREATE TABLE `question` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_quiz`     INT UNSIGNED NOT NULL,
  `libelle`     VARCHAR(255) NOT NULL,
  `explication` TEXT NULL COMMENT 'Affichée après la réponse',
  PRIMARY KEY (`id`),
  KEY `idx_question_quiz` (`id_quiz`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Les 500 questions (10 par quiz)';

CREATE TABLE `proposition` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_question`  INT UNSIGNED NOT NULL,
  `libelle`      VARCHAR(255) NOT NULL,
  `est_correcte` TINYINT(1)   NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_proposition_question` (`id_question`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Les 4 réponses possibles par question (2 000 lignes)';

CREATE TABLE `partie` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_utilisateur`  INT UNSIGNED NOT NULL,
  `id_quiz`         INT UNSIGNED NOT NULL,
  `score`           TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Nombre de bonnes réponses',
  `nb_questions`    TINYINT UNSIGNED NOT NULL DEFAULT 10,
  `duree_secondes`  SMALLINT UNSIGNED NULL,
  `date_partie`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_partie_utilisateur` (`id_utilisateur`),
  KEY `idx_partie_quiz` (`id_quiz`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Une partie jouée = un score (base du classement)';

CREATE TABLE `reponse` (
  `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_partie`        INT UNSIGNED NOT NULL,
  `id_question`      INT UNSIGNED NOT NULL,
  `id_proposition`   INT UNSIGNED NULL COMMENT 'NULL = temps écoulé, sans réponse',
  `est_correcte`     TINYINT(1)   NOT NULL DEFAULT 0,
  `temps_reponse_ms` INT UNSIGNED NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_reponse_partie_question` (`id_partie`, `id_question`),
  KEY `idx_reponse_question` (`id_question`),
  KEY `idx_reponse_proposition` (`id_proposition`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Détail question par question d''une partie';

-- ---------------------------------------------------------------------
--  Clés étrangères (7)
-- ---------------------------------------------------------------------
ALTER TABLE `question`
  ADD CONSTRAINT `fk_question_quiz`
  FOREIGN KEY (`id_quiz`) REFERENCES `quiz` (`id`)
  ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `proposition`
  ADD CONSTRAINT `fk_proposition_question`
  FOREIGN KEY (`id_question`) REFERENCES `question` (`id`)
  ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `partie`
  ADD CONSTRAINT `fk_partie_utilisateur`
  FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateur` (`id`)
  ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `partie`
  ADD CONSTRAINT `fk_partie_quiz`
  FOREIGN KEY (`id_quiz`) REFERENCES `quiz` (`id`)
  ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `reponse`
  ADD CONSTRAINT `fk_reponse_partie`
  FOREIGN KEY (`id_partie`) REFERENCES `partie` (`id`)
  ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `reponse`
  ADD CONSTRAINT `fk_reponse_question`
  FOREIGN KEY (`id_question`) REFERENCES `question` (`id`)
  ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `reponse`
  ADD CONSTRAINT `fk_reponse_proposition`
  FOREIGN KEY (`id_proposition`) REFERENCES `proposition` (`id`)
  ON DELETE SET NULL ON UPDATE CASCADE;
