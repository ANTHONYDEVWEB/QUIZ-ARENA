<?php

/**
 * =====================================================================
 *  App\Model\Classement — les scores, calculés par la base
 * ---------------------------------------------------------------------
 *  RÈGLE DU CLASSEMENT GÉNÉRAL
 *  On ne retient que le MEILLEUR score de chaque joueur sur chaque quiz,
 *  puis on additionne. Sans ça, rejouer 50 fois un quiz facile
 *  suffirait à devenir premier.
 *
 *  La sous-requête fait le tri une fois pour toutes :
 *      SELECT id_utilisateur, id_quiz, MAX(score) ... GROUP BY les deux
 *  puis on additionne ces maximums par joueur.
 * =====================================================================
 */

declare(strict_types=1);

namespace App\Model;

use App\Core\Database;

final class Classement
{
    /**
     * Classement général (somme des meilleurs scores par quiz).
     *
     * @return array<int, array{id: int, pseudo: string, total: int, quiz_joues: int, meilleur: int, rang: int}>
     */
    public static function general(int $limite = 100): array
    {
        $sql = 'SELECT u.id,
                       u.pseudo,
                       SUM(m.score)     AS total,
                       COUNT(m.id_quiz) AS quiz_joues,
                       MAX(m.score)     AS meilleur
                FROM (
                    SELECT id_utilisateur, id_quiz, MAX(score) AS score
                    FROM partie
                    GROUP BY id_utilisateur, id_quiz
                ) m
                JOIN utilisateur u ON u.id = m.id_utilisateur
                GROUP BY u.id, u.pseudo
                ORDER BY total DESC, meilleur DESC
                LIMIT ' . (int) $limite;

        $lignes = Database::pdo()->query($sql)->fetchAll();

        $classement = [];
        $rang       = 0;

        foreach ($lignes as $ligne) {
            $rang++;

            $classement[] = [
                'id'         => (int) $ligne['id'],
                'pseudo'     => (string) $ligne['pseudo'],
                'total'      => (int) $ligne['total'],
                'quiz_joues' => (int) $ligne['quiz_joues'],
                'meilleur'   => (int) $ligne['meilleur'],
                'rang'       => $rang,
            ];
        }

        return $classement;
    }

    /**
     * Classement d'un quiz : meilleur score de chaque participant.
     * À score égal, la meilleure durée départage.
     *
     * @return array<int, array{pseudo: string, meilleur: int, duree: int, tentatives: int, rang: int}>
     */
    public static function parQuiz(int $idQuiz, int $limite = 50): array
    {
        $sql = 'SELECT u.pseudo,
                       MAX(p.score)           AS meilleur,
                       MIN(p.duree_secondes)  AS duree,
                       COUNT(*)               AS tentatives
                FROM partie p
                JOIN utilisateur u ON u.id = p.id_utilisateur
                WHERE p.id_quiz = :quiz
                GROUP BY u.id, u.pseudo
                ORDER BY meilleur DESC, duree ASC
                LIMIT ' . (int) $limite;

        $requete = Database::pdo()->prepare($sql);
        $requete->execute(['quiz' => $idQuiz]);

        $classement = [];
        $rang       = 0;

        foreach ($requete->fetchAll() as $ligne) {
            $rang++;

            $classement[] = [
                'pseudo'     => (string) $ligne['pseudo'],
                'meilleur'   => (int) $ligne['meilleur'],
                'duree'      => (int) $ligne['duree'],
                'tentatives' => (int) $ligne['tentatives'],
                'rang'       => $rang,
            ];
        }

        return $classement;
    }

    /**
     * Les quiz qui ont déjà été joués au moins une fois.
     *
     * @return array<int, array{id: int, titre: string, categorie: string, joueurs: int, meilleur: int}>
     */
    public static function quizJoues(): array
    {
        $sql = 'SELECT z.id, z.titre, z.categorie,
                       COUNT(DISTINCT p.id_utilisateur) AS joueurs,
                       COALESCE(MAX(p.score), 0)        AS meilleur
                FROM quiz z
                JOIN partie p ON p.id_quiz = z.id
                GROUP BY z.id, z.titre, z.categorie
                ORDER BY z.categorie, z.titre';

        $quiz = [];

        foreach (Database::pdo()->query($sql)->fetchAll() as $ligne) {
            $quiz[] = [
                'id'        => (int) $ligne['id'],
                'titre'     => (string) $ligne['titre'],
                'categorie' => (string) $ligne['categorie'],
                'joueurs'   => (int) $ligne['joueurs'],
                'meilleur'  => (int) $ligne['meilleur'],
            ];
        }

        return $quiz;
    }
}
