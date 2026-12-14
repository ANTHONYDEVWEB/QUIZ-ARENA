<?php

/**
 * =====================================================================
 *  App\Model\Quiz — accès à la table `quiz`
 * ---------------------------------------------------------------------
 *  Structure réelle (vérifiée sur la base du projet) :
 *    id          INT UNSIGNED AUTO_INCREMENT
 *    titre       VARCHAR(100)
 *    categorie   VARCHAR(60)     <- la catégorie est ici, en texte
 *    description VARCHAR(255)
 *    difficulte  TINYINT UNSIGNED (1 = facile, 2 = moyen, 3 = difficile)
 *
 *  La difficulté est un ENTIER en base : la traduction en libellé et en
 *  couleur est un choix d'affichage, donc elle vit dans le modèle.
 * =====================================================================
 */

declare(strict_types=1);

namespace App\Model;

use App\Core\Database;

final class Quiz
{
    /** Traduction des niveaux stockés en base. */
    public const DIFFICULTES = [
        1 => ['libelle' => 'Facile',    'couleur' => '#34D399'],
        2 => ['libelle' => 'Moyen',     'couleur' => '#FBBF24'],
        3 => ['libelle' => 'Difficile', 'couleur' => '#FF5C7A'],
    ];

    /**
     * Les quiz d'une catégorie, avec leur nombre réel de questions.
     *
     * @return array<int, array{id: int, titre: string, description: string|null, difficulte: int, difficulte_libelle: string, difficulte_couleur: string, nb_questions: int}>
     */
    public static function parCategorie(string $categorie): array
    {
        // LEFT JOIN : un quiz sans question doit quand même s'afficher (0).
        // GROUP BY + COUNT : le nombre de questions vient de la base, il
        // n'est jamais écrit à la main dans la vue.
        $sql = 'SELECT z.id, z.titre, z.description, z.difficulte,
                       COUNT(q.id) AS nb_questions
                FROM quiz z
                LEFT JOIN question q ON q.id_quiz = z.id
                WHERE z.categorie = :categorie
                GROUP BY z.id, z.titre, z.description, z.difficulte
                ORDER BY z.difficulte, z.titre';

        $requete = Database::pdo()->prepare($sql);
        $requete->execute(['categorie' => $categorie]);

        $quiz = [];

        foreach ($requete->fetchAll() as $ligne) {
            $niveau = (int) $ligne['difficulte'];
            $meta   = self::DIFFICULTES[$niveau] ?? ['libelle' => 'Non défini', 'couleur' => '#7C5CFF'];

            $quiz[] = [
                'id'                => (int) $ligne['id'],
                'titre'             => (string) $ligne['titre'],
                'description'       => $ligne['description'] !== null ? (string) $ligne['description'] : null,
                'difficulte'        => $niveau,
                'difficulte_libelle' => $meta['libelle'],
                'difficulte_couleur' => $meta['couleur'],
                'nb_questions'      => (int) $ligne['nb_questions'],
            ];
        }

        return $quiz;
    }

    /**
     * Un quiz par son identifiant (servira au moteur de jeu).
     *
     * @return array{id: int, titre: string, description: string|null, categorie: string, difficulte: int}|null
     */
    public static function parId(int $id): ?array
    {
        $sql = 'SELECT id, titre, description, categorie, difficulte
                FROM quiz
                WHERE id = :id
                LIMIT 1';

        $requete = Database::pdo()->prepare($sql);
        $requete->execute(['id' => $id]);

        $ligne = $requete->fetch();

        if ($ligne === false) {
            return null;
        }

        return [
            'id'          => (int) $ligne['id'],
            'titre'       => (string) $ligne['titre'],
            'description' => $ligne['description'] !== null ? (string) $ligne['description'] : null,
            'categorie'   => (string) $ligne['categorie'],
            'difficulte'  => (int) $ligne['difficulte'],
        ];
    }
}
