-- =====================================================================
--  QUIZ ARENA — 03 — Requêtes de l'application
-- ---------------------------------------------------------------------
--  Ce fichier n'est PAS exécuté tel quel : c'est la bibliothèque de
--  requêtes que les pages PHP utiliseront. Chaque requête est testée
--  et commentée.
--
--  RAPPEL SÉCURITÉ : en PHP, ces requêtes passent par PDO en mode
--  « préparé » (:param). On ne colle JAMAIS une variable dans une
--  chaîne SQL — c'est ainsi qu'on évite l'injection SQL.
-- =====================================================================

USE quiz_arena;


-- =====================================================================
--  A. LECTURE — ÉCRAN CATÉGORIES
-- =====================================================================

-- A1. Les 10 catégories + leur nombre de quiz actifs
--     LEFT JOIN : une catégorie sans quiz doit quand même s'afficher (0).
SELECT c.id, c.nom, c.slug, c.description, c.icone, c.couleur,
       COUNT(q.id) AS nb_quiz
FROM categorie c
LEFT JOIN quiz q ON q.categorie_id = c.id AND q.est_actif = 1
GROUP BY c.id, c.nom, c.slug, c.description, c.icone, c.couleur
ORDER BY c.position;


-- A2. Les quiz d'une catégorie, avec leur badge de difficulté
SELECT q.id, q.titre, q.slug, q.description,
       q.duree_limite_sec, q.nb_questions_affichees,
       d.niveau, d.libelle AS difficulte, d.couleur AS couleur_difficulte
FROM quiz q
JOIN difficulte d ON d.id = q.difficulte_id
WHERE q.categorie_id = 1 AND q.est_actif = 1
ORDER BY d.id, q.titre;


-- =====================================================================
--  B. MOTEUR DE QUIZ
-- =====================================================================

-- B1. Tirage de N questions au hasard dans un quiz
--     ORDER BY RAND() convient très bien jusqu'à quelques milliers de
--     lignes. Au-delà, on tire un OFFSET aléatoire à la place.
SELECT id, libelle, explication
FROM question
WHERE quiz_id = 1
ORDER BY RAND()
LIMIT 10;


-- B2. Les 4 propositions d'une question — VERSION JOUET
--     On ne sélectionne PAS est_correcte : la bonne réponse ne doit
--     jamais partir dans le HTML, sinon elle est lisible dans le code
--     source (triche immédiate).
SELECT id, libelle, position
FROM proposition
WHERE question_id = 1
ORDER BY position;


-- B3. Les 4 propositions — VERSION ADMINISTRATION (back-office)
SELECT id, libelle, est_correcte, position
FROM proposition
WHERE question_id = 1
ORDER BY position;


-- B4. Ouvrir une partie
INSERT INTO partie (utilisateur_id, quiz_id, nb_questions, statut)
VALUES (1, 1, 10, 'en_cours');
-- En PHP : $pdo->lastInsertId() donne l'id de la partie créée.


-- B5. Enregistrer une réponse — SANS FAIRE CONFIANCE AU CLIENT
--     est_correcte est lu en base, pas envoyé par le navigateur.
--     Si le WHERE ne trouve rien (proposition d'un autre quiz), aucune
--     ligne n'est insérée : c'est la protection anti-triche.
INSERT INTO reponse (partie_id, question_id, proposition_id, est_correcte, temps_reponse_ms)
SELECT 12, p.question_id, p.id, p.est_correcte, 8500
FROM proposition p
WHERE p.id = 26 AND p.question_id = 7;


-- B6. Clôturer la partie et calculer le score en base
UPDATE partie p
SET p.nb_bonnes_reponses = (
        SELECT COUNT(*) FROM reponse r
        WHERE r.partie_id = p.id AND r.est_correcte = 1
    ),
    p.score = (
        SELECT COUNT(*) * 10 FROM reponse r
        WHERE r.partie_id = p.id AND r.est_correcte = 1
    ),
    p.duree_secondes = TIMESTAMPDIFF(SECOND, p.date_partie, NOW()),
    p.date_fin = NOW(),
    p.statut = 'terminee'
WHERE p.id = 12;


-- B7. Écran de correction : ce que j'ai répondu et la bonne réponse
SELECT q.position,
       q.libelle            AS question,
       pd.libelle           AS ma_reponse,
       pc.libelle           AS bonne_reponse,
       r.est_correcte,
       q.explication
FROM reponse r
JOIN question q            ON q.id  = r.question_id
LEFT JOIN proposition pd   ON pd.id = r.proposition_id
JOIN proposition pc        ON pc.question_id = q.id AND pc.est_correcte = 1
WHERE r.partie_id = 1
ORDER BY q.position;


-- =====================================================================
--  C. CLASSEMENT
-- =====================================================================

-- C1. Classement global = somme du MEILLEUR score de chaque quiz.
--     Deux étapes : on réduit d'abord à (utilisateur, quiz, max),
--     puis on additionne. C'est la traduction de la règle du jeu.
--     RANK() nécessite MySQL 8+ ou MariaDB 10.2+ (voir C3 sinon).
WITH meilleurs AS (
    SELECT utilisateur_id, quiz_id, MAX(score) AS score
    FROM partie
    WHERE statut = 'terminee'
    GROUP BY utilisateur_id, quiz_id
)
SELECT u.id,
       u.pseudo,
       SUM(m.score)        AS total_points,
       COUNT(m.quiz_id)    AS quiz_joues,
       RANK() OVER (ORDER BY SUM(m.score) DESC) AS rang
FROM meilleurs m
JOIN utilisateur u ON u.id = m.utilisateur_id
GROUP BY u.id, u.pseudo
ORDER BY total_points DESC;


-- C2. Classement d'un quiz précis
SELECT u.pseudo, p.score, p.duree_secondes, p.date_partie
FROM partie p
JOIN utilisateur u ON u.id = p.utilisateur_id
WHERE p.quiz_id = 1 AND p.statut = 'terminee'
ORDER BY p.score DESC, p.duree_secondes ASC
LIMIT 20;


-- C3. Version sans fonction de fenêtrage (MySQL 5.7) : le rang se
--     calcule en PHP avec un simple compteur dans la boucle.
SELECT u.pseudo, SUM(m.score) AS total_points
FROM (
    SELECT utilisateur_id, quiz_id, MAX(score) AS score
    FROM partie
    WHERE statut = 'terminee'
    GROUP BY utilisateur_id, quiz_id
) m
JOIN utilisateur u ON u.id = m.utilisateur_id
GROUP BY u.id, u.pseudo
ORDER BY total_points DESC;


-- C4. Tableau de bord : les statistiques d'un joueur
SELECT COUNT(*)                        AS parties_jouees,
       COALESCE(SUM(score), 0)         AS points_cumules,
       COALESCE(MAX(score), 0)         AS meilleur_score,
       COALESCE(ROUND(AVG(score)), 0)  AS score_moyen,
       MIN(date_partie)                AS premiere_partie
FROM partie
WHERE utilisateur_id = 1 AND statut = 'terminee';


-- =====================================================================
--  D. STATISTIQUES & CONTRÔLES QUALITÉ (démonstration jury)
-- =====================================================================

-- D1. Les questions les plus ratées d'un quiz
SELECT q.libelle,
       COUNT(*)                                          AS nb_reponses,
       SUM(r.est_correcte = 0)                           AS nb_echecs,
       ROUND(100 * SUM(r.est_correcte = 0) / COUNT(*), 1) AS taux_echec
FROM reponse r
JOIN question q ON q.id = r.question_id
JOIN partie pa  ON pa.id = r.partie_id
WHERE pa.quiz_id = 1 AND pa.statut = 'terminee'
GROUP BY q.id, q.libelle
ORDER BY taux_echec DESC
LIMIT 5;


-- D2. CONTRÔLE : questions qui n'ont pas exactement 1 bonne réponse
SELECT q.id, q.libelle, SUM(p.est_correcte) AS nb_correctes
FROM question q
JOIN proposition p ON p.question_id = q.id
GROUP BY q.id, q.libelle
HAVING SUM(p.est_correcte) <> 1;


-- D3. CONTRÔLE : questions qui n'ont pas exactement 4 propositions
SELECT q.id, q.libelle, COUNT(p.id) AS nb_propositions
FROM question q
LEFT JOIN proposition p ON p.question_id = q.id
GROUP BY q.id, q.libelle
HAVING COUNT(p.id) <> 4;


-- D4. CONTRÔLE : quiz qui n'ont pas 10 questions
SELECT z.id, z.titre, COUNT(q.id) AS nb_questions
FROM quiz z
LEFT JOIN question q ON q.quiz_id = z.id
GROUP BY z.id, z.titre
HAVING COUNT(q.id) <> 10;


-- D5. CONTRÔLE : catégories encore vides (reste à produire)
SELECT c.nom, COUNT(q.id) AS nb_quiz
FROM categorie c
LEFT JOIN quiz q ON q.categorie_id = c.id
GROUP BY c.id, c.nom
HAVING COUNT(q.id) = 0
ORDER BY c.position;


-- D6. CONTRÔLE : incohérence entre le score et le nombre de bonnes réponses
SELECT p.id, p.score, p.nb_bonnes_reponses, p.nb_bonnes_reponses * 10 AS score_attendu
FROM partie p
WHERE p.statut = 'terminee' AND p.score <> p.nb_bonnes_reponses * 10;
