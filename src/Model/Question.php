<?php

/**
 * =====================================================================
 *  App\Model\Question — tirage et vérification des questions
 * ---------------------------------------------------------------------
 *  RÈGLE DE SÉCURITÉ FONDAMENTALE
 *  La colonne `est_correcte` ne sort JAMAIS vers le navigateur avant
 *  que le joueur ait répondu. Sinon, un simple F12 dans le HTML
 *  révélerait toutes les bonnes réponses.
 * =====================================================================
 */

declare(strict_types=1);

namespace App\Model;

use App\Core\Database;

final class Question
{
    /**
     * Tire N identifiants de questions au hasard dans un quiz.
     *
     * ORDER BY RAND() suffit très largement pour 10 questions parmi 500.
     * Sur des millions de lignes, on utiliserait une autre stratégie.
     *
     * @return list<int>
     */
    public static function tirerIds(int $idQuiz, int $nombre): array
    {
        // (int) sur $nombre : on ne concatène jamais une valeur non vérifiée
        // dans une requête. LIMIT n'accepte pas de paramètre lié en PDO.
        $sql = 'SELECT id
                FROM question
                WHERE id_quiz = :quiz
                ORDER BY RAND()
                LIMIT ' . (int) $nombre;

        $requete = Database::pdo()->prepare($sql);
        $requete->execute(['quiz' => $idQuiz]);

        return array_map('intval', $requete->fetchAll(\PDO::FETCH_COLUMN));
    }

    /**
     * @return array{id: int, libelle: string, explication: string|null}|null
     */
    public static function parId(int $id): ?array
    {
        $requete = Database::pdo()->prepare(
            'SELECT id, libelle, explication FROM question WHERE id = :id LIMIT 1'
        );
        $requete->execute(['id' => $id]);

        $ligne = $requete->fetch();

        if ($ligne === false) {
            return null;
        }

        return [
            'id'          => (int) $ligne['id'],
            'libelle'     => (string) $ligne['libelle'],
            'explication' => $ligne['explication'] !== null ? (string) $ligne['explication'] : null,
        ];
    }

    /**
     * Les 4 propositions d'une question — SANS révéler la bonne réponse.
     *
     * @return array<int, array{id: int, libelle: string}>
     */
    public static function propositions(int $idQuestion): array
    {
        $requete = Database::pdo()->prepare(
            'SELECT id, libelle FROM proposition WHERE id_question = :id ORDER BY id'
        );
        $requete->execute(['id' => $idQuestion]);

        $propositions = [];

        foreach ($requete->fetchAll() as $ligne) {
            $propositions[] = [
                'id'      => (int) $ligne['id'],
                'libelle' => (string) $ligne['libelle'],
            ];
        }

        return $propositions;
    }

    /**
     * Vérifie une réponse côté serveur.
     *
     * @return array{correcte: bool, id_bonne: int, libelle_bonne: string}|null
     *         null si la proposition n'appartient pas à cette question
     */
    public static function verifier(int $idQuestion, int $idProposition): ?array
    {
        $requete = Database::pdo()->prepare(
            'SELECT est_correcte FROM proposition WHERE id = :prop AND id_question = :question LIMIT 1'
        );
        $requete->execute([
            'prop'     => $idProposition,
            'question' => $idQuestion,
        ]);

        $valeur = $requete->fetchColumn();

        // La proposition existe-t-elle vraiment pour cette question ?
        if ($valeur === false) {
            return null;
        }

        $bonne = Database::pdo()->prepare(
            'SELECT id, libelle FROM proposition WHERE id_question = :question AND est_correcte = 1 LIMIT 1'
        );
        $bonne->execute(['question' => $idQuestion]);
        $ligneBonne = $bonne->fetch();

        return [
            'correcte'       => (int) $valeur === 1,
            'id_bonne'       => $ligneBonne !== false ? (int) $ligneBonne['id'] : 0,
            'libelle_bonne'  => $ligneBonne !== false ? (string) $ligneBonne['libelle'] : '',
        ];
    }
}
