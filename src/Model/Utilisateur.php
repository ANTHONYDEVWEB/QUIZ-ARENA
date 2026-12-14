<?php

/**
 * =====================================================================
 *  App\Model\Utilisateur — accès à la table `utilisateur`
 * ---------------------------------------------------------------------
 *  Toutes les requêtes sont PRÉPARÉES (:param). Une valeur fournie par
 *  l'utilisateur ne touche jamais la chaîne SQL : elle voyage à part,
 *  et MySQL ne peut pas l'interpréter comme du code.
 *  C'est la protection de fond contre l'injection SQL.
 *
 *  Structure réelle de la table (vérifiée sur la base du projet) :
 *    id                 INT UNSIGNED AUTO_INCREMENT
 *    pseudo             VARCHAR(20)  UNIQUE  NOT NULL
 *    mot_de_passe_hash  VARCHAR(255) NOT NULL
 *    date_creation      DATETIME DEFAULT CURRENT_TIMESTAMP
 *    derniere_connexion DATETIME NULL
 * =====================================================================
 */

declare(strict_types=1);

namespace App\Model;

use App\Core\Database;

final class Utilisateur
{
    /**
     * @return array{id: int, pseudo: string, mot_de_passe_hash: string, date_creation: string, derniere_connexion: string|null}|null
     */
    public static function parPseudo(string $pseudo): ?array
    {
        $sql = 'SELECT id, pseudo, mot_de_passe_hash, date_creation, derniere_connexion
                FROM utilisateur
                WHERE pseudo = :pseudo
                LIMIT 1';

        $requete = Database::pdo()->prepare($sql);
        $requete->execute(['pseudo' => $pseudo]);

        $ligne = $requete->fetch();

        return $ligne === false ? null : $ligne;
    }

    /**
     * @return array{id: int, pseudo: string, date_creation: string, derniere_connexion: string|null}|null
     */
    public static function parId(int $id): ?array
    {
        $sql = 'SELECT id, pseudo, date_creation, derniere_connexion
                FROM utilisateur
                WHERE id = :id
                LIMIT 1';

        $requete = Database::pdo()->prepare($sql);
        $requete->execute(['id' => $id]);

        $ligne = $requete->fetch();

        return $ligne === false ? null : $ligne;
    }

    public static function pseudoExiste(string $pseudo): bool
    {
        $requete = Database::pdo()->prepare('SELECT 1 FROM utilisateur WHERE pseudo = :pseudo LIMIT 1');
        $requete->execute(['pseudo' => $pseudo]);

        return $requete->fetchColumn() !== false;
    }

    /**
     * Crée un compte et retourne son identifiant.
     *
     * password_hash() génère un condensat irréversible (bcrypt par défaut).
     * On ne stocke JAMAIS le mot de passe, même chiffré : un chiffrement
     * est réversible, un hachage ne l'est pas.
     */
    public static function creer(string $pseudo, string $motDePasse): int
    {
        $hash = password_hash($motDePasse, PASSWORD_DEFAULT);

        $sql = 'INSERT INTO utilisateur (pseudo, mot_de_passe_hash)
                VALUES (:pseudo, :hash)';

        $requete = Database::pdo()->prepare($sql);
        $requete->execute([
            'pseudo' => $pseudo,
            'hash'   => $hash,
        ]);

        return (int) Database::pdo()->lastInsertId();
    }

    /** Met à jour le condensat (changement d'algorithme ou de coût). */
    public static function majMotDePasse(int $id, string $motDePasse): void
    {
        $requete = Database::pdo()->prepare(
            'UPDATE utilisateur SET mot_de_passe_hash = :hash WHERE id = :id'
        );

        $requete->execute([
            'hash' => password_hash($motDePasse, PASSWORD_DEFAULT),
            'id'   => $id,
        ]);
    }

    public static function majDerniereConnexion(int $id): void
    {
        $requete = Database::pdo()->prepare(
            'UPDATE utilisateur SET derniere_connexion = NOW() WHERE id = :id'
        );

        $requete->execute(['id' => $id]);
    }

    /**
     * Statistiques du joueur, calculées par la base.
     *
     * @return array{parties: int, bonnes_reponses: int, questions_jouees: int, meilleur_score: int, derniere_partie: string|null}
     */
    public static function statistiques(int $id): array
    {
        $sql = 'SELECT COUNT(*)                        AS parties,
                       COALESCE(SUM(score), 0)         AS bonnes_reponses,
                       COALESCE(SUM(nb_questions), 0)  AS questions_jouees,
                       COALESCE(MAX(score), 0)         AS meilleur_score,
                       MAX(date_partie)                AS derniere_partie
                FROM partie
                WHERE id_utilisateur = :id';

        $requete = Database::pdo()->prepare($sql);
        $requete->execute(['id' => $id]);

        /** @var array<string, mixed>|false $ligne */
        $ligne = $requete->fetch();

        if ($ligne === false) {
            return [
                'parties'         => 0,
                'bonnes_reponses' => 0,
                'questions_jouees' => 0,
                'meilleur_score'  => 0,
                'derniere_partie' => null,
            ];
        }

        return [
            'parties'          => (int) $ligne['parties'],
            'bonnes_reponses'  => (int) $ligne['bonnes_reponses'],
            'questions_jouees' => (int) $ligne['questions_jouees'],
            'meilleur_score'   => (int) $ligne['meilleur_score'],
            'derniere_partie'  => $ligne['derniere_partie'] !== null ? (string) $ligne['derniere_partie'] : null,
        ];
    }
}
