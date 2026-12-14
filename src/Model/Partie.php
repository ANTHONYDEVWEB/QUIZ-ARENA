<?php

/**
 * =====================================================================
 *  App\Model\Partie — une tentative de quiz
 * ---------------------------------------------------------------------
 *  Structure réelle de la table `partie` :
 *    id, id_utilisateur, id_quiz, score, nb_questions,
 *    duree_secondes, date_partie
 *
 *  Le score n'est JAMAIS envoyé par le navigateur : il est recalculé
 *  par la base à partir de la table `reponse` (voir terminer()).
 * =====================================================================
 */

declare(strict_types=1);

namespace App\Model;

use App\Core\Database;

final class Partie
{
    /** Ouvre une partie et retourne son identifiant. */
    public static function creer(int $idUtilisateur, int $idQuiz, int $nbQuestions): int
    {
        $requete = Database::pdo()->prepare(
            'INSERT INTO partie (id_utilisateur, id_quiz, score, nb_questions, duree_secondes)
             VALUES (:utilisateur, :quiz, 0, :nb, 0)'
        );

        $requete->execute([
            'utilisateur' => $idUtilisateur,
            'quiz'        => $idQuiz,
            'nb'          => $nbQuestions,
        ]);

        return (int) Database::pdo()->lastInsertId();
    }

    /** Enregistre la réponse à une question (une seule par question). */
    public static function enregistrerReponse(
        int $idPartie,
        int $idQuestion,
        ?int $idProposition,
        bool $correcte,
        ?int $tempsMs
    ): void {
        $requete = Database::pdo()->prepare(
            'INSERT INTO reponse (id_partie, id_question, id_proposition, est_correcte, temps_reponse_ms)
             VALUES (:partie, :question, :proposition, :correcte, :temps)
             ON DUPLICATE KEY UPDATE
                 id_proposition = VALUES(id_proposition),
                 est_correcte   = VALUES(est_correcte),
                 temps_reponse_ms = VALUES(temps_reponse_ms)'
        );

        $requete->execute([
            'partie'      => $idPartie,
            'question'    => $idQuestion,
            'proposition' => $idProposition,
            'correcte'    => $correcte ? 1 : 0,
            'temps'       => $tempsMs,
        ]);
    }

    /**
     * Clôture la partie : le score est CALCULÉ PAR LA BASE.
     * Le navigateur ne peut donc pas « offrir » 10/10 à un joueur.
     */
    public static function terminer(int $idPartie, int $dureeSecondes): void
    {
        $requete = Database::pdo()->prepare(
            'UPDATE partie p
             SET p.score = (
                     SELECT COUNT(*) FROM reponse r
                     WHERE r.id_partie = p.id AND r.est_correcte = 1
                 ),
                 p.duree_secondes = :duree
             WHERE p.id = :id'
        );

        $requete->execute([
            'duree' => $dureeSecondes,
            'id'    => $idPartie,
        ]);
    }

    /**
     * @return array{id: int, id_utilisateur: int, id_quiz: int, score: int, nb_questions: int, duree_secondes: int, date_partie: string}|null
     */
    public static function parId(int $idPartie): ?array
    {
        $requete = Database::pdo()->prepare(
            'SELECT id, id_utilisateur, id_quiz, score, nb_questions, duree_secondes, date_partie
             FROM partie WHERE id = :id LIMIT 1'
        );
        $requete->execute(['id' => $idPartie]);

        $ligne = $requete->fetch();

        if ($ligne === false) {
            return null;
        }

        return [
            'id'              => (int) $ligne['id'],
            'id_utilisateur'  => (int) $ligne['id_utilisateur'],
            'id_quiz'         => (int) $ligne['id_quiz'],
            'score'           => (int) $ligne['score'],
            'nb_questions'    => (int) $ligne['nb_questions'],
            'duree_secondes'  => (int) $ligne['duree_secondes'],
            'date_partie'     => (string) $ligne['date_partie'],
        ];
    }

    /**
     * Détail d'une partie : une ligne par question, pour le récapitulatif
     * et le graphique en barres.
     *
     * @return array<int, array{libelle: string, correcte: bool, donnee: string|null, bonne: string, explication: string|null}>
     */
    public static function details(int $idPartie): array
    {
        $sql = 'SELECT q.libelle,
                       r.est_correcte,
                       pd.libelle       AS donnee,
                       pc.libelle       AS bonne,
                       q.explication
                FROM reponse r
                JOIN question q           ON q.id  = r.id_question
                LEFT JOIN proposition pd  ON pd.id = r.id_proposition
                JOIN proposition pc       ON pc.id_question = q.id AND pc.est_correcte = 1
                WHERE r.id_partie = :partie
                ORDER BY r.id';

        $requete = Database::pdo()->prepare($sql);
        $requete->execute(['partie' => $idPartie]);

        $details = [];

        foreach ($requete->fetchAll() as $ligne) {
            $details[] = [
                'libelle'     => (string) $ligne['libelle'],
                'correcte'    => (int) $ligne['est_correcte'] === 1,
                'donnee'      => $ligne['donnee'] !== null ? (string) $ligne['donnee'] : null,
                'bonne'       => (string) $ligne['bonne'],
                'explication' => $ligne['explication'] !== null ? (string) $ligne['explication'] : null,
            ];
        }

        return $details;
    }
}
