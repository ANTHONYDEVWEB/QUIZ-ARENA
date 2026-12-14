<?php

/**
 * =====================================================================
 *  App\Model\Categorie — lecture des catégories depuis la base
 * ---------------------------------------------------------------------
 *  MODÈLE : c'est la seule couche autorisée à écrire du SQL.
 *  Le contrôleur appelle ces méthodes, la vue affiche le résultat.
 *
 *  PARTICULARITÉ DE LA BASE ACTUELLE
 *  La catégorie n'est pas une table mais une colonne texte de `quiz`.
 *  On la lit donc avec un GROUP BY :
 *
 *      SELECT categorie, COUNT(*) FROM quiz GROUP BY categorie
 *
 *  Les couleurs et les icônes, elles, ne sont pas des données métier :
 *  ce sont des choix d'affichage. Elles restent donc dans le code,
 *  dans la constante META ci-dessous.
 * =====================================================================
 */

declare(strict_types=1);

namespace App\Model;

use App\Core\Database;

final class Categorie
{
    /**
     * Métadonnées d'affichage, indexées par le nom exact en base.
     * Les couleurs proviennent de la maquette Figma (extraites au pixel)
     * et dépassent toutes le ratio de contraste 3:1 sur fond sombre.
     */
    private const META = [
        'HTML & CSS'       => ['couleur' => '#F87744', 'icone' => 'code-xml'],
        'JavaScript'       => ['couleur' => '#F9D34C', 'icone' => 'braces'],
        'PHP'              => ['couleur' => '#9349E8', 'icone' => 'file-code'],
        'Bases de données' => ['couleur' => '#4883ED', 'icone' => 'database'],
        'Réseaux'          => ['couleur' => '#2CDCC0', 'icone' => 'network'],
        'Cybersécurité'    => ['couleur' => '#C83853', 'icone' => 'shield-check'],
        'Git'              => ['couleur' => '#F370B4', 'icone' => 'git-branch'],
        'Droit & RGPD'     => ['couleur' => '#21C45D', 'icone' => 'scale'],
        'Bureautique'      => ['couleur' => '#CC9444', 'icone' => 'briefcase'],
        'IA & Data'        => ['couleur' => '#7A5AFB', 'icone' => 'sparkles'],
    ];

    /** Ordre d'affichage voulu (celui de la maquette). */
    private const ORDRE = [
        'HTML & CSS',
        'JavaScript',
        'PHP',
        'Bases de données',
        'Réseaux',
        'Cybersécurité',
        'Git',
        'Droit & RGPD',
        'Bureautique',
        'IA & Data',
    ];

    /**
     * Les catégories présentes en base, avec leur nombre de quiz.
     *
     * @return array<int, array{nom: string, slug: string, couleur: string, icone: string, quiz: int}>
     */
    public static function toutes(): array
    {
        // Requête préparée non nécessaire ici : aucune valeur extérieure
        // n'est injectée. Les paramètres n'apparaissent que si l'utilisateur
        // peut influencer la requête.
        $sql = 'SELECT categorie AS nom, COUNT(*) AS nb_quiz
                FROM quiz
                GROUP BY categorie';

        $lignes = Database::pdo()->query($sql)->fetchAll();

        $categories = [];

        foreach ($lignes as $ligne) {
            $nom  = (string) $ligne['nom'];
            $meta = self::META[$nom] ?? ['couleur' => '#7C5CFF', 'icone' => 'help-circle'];

            $categories[] = [
                'nom'     => $nom,
                'slug'    => self::slug($nom),
                'couleur' => $meta['couleur'],
                'icone'   => $meta['icone'],
                'quiz'    => (int) $ligne['nb_quiz'],
            ];
        }

        // Tri selon l'ordre défini dans ORDRE (les inconnues passent à la fin).
        $position = array_flip(self::ORDRE);

        usort(
            $categories,
            static fn (array $a, array $b): int =>
                ($position[$a['nom']] ?? 99) <=> ($position[$b['nom']] ?? 99)
        );

        return $categories;
    }

    /**
     * Chiffres du bandeau d'accueil, en UNE seule requête.
     *
     * @return array{categories: int, quiz: int, questions: int}
     */
    public static function statistiques(): array
    {
        $sql = 'SELECT (SELECT COUNT(DISTINCT categorie) FROM quiz) AS categories,
                       (SELECT COUNT(*) FROM quiz)                AS quiz,
                       (SELECT COUNT(*) FROM question)            AS questions';

        /** @var array{categories: int, quiz: int, questions: int} $ligne */
        $ligne = Database::pdo()->query($sql)->fetch();

        return array_map('intval', $ligne);
    }

    /**
     * Liste de secours : si la base est indisponible, la page d'accueil
     * reste lisible au lieu d'afficher une erreur fatale.
     * Les compteurs sont à 0 : on n'invente jamais un chiffre.
     *
     * @return array<int, array{nom: string, slug: string, couleur: string, icone: string, quiz: int}>
     */
    public static function parDefaut(): array
    {
        $categories = [];

        foreach (self::ORDRE as $nom) {
            $categories[] = [
                'nom'     => $nom,
                'slug'    => self::slug($nom),
                'couleur' => self::META[$nom]['couleur'],
                'icone'   => self::META[$nom]['icone'],
                'quiz'    => 0,
            ];
        }

        return $categories;
    }

    /**
     * Transforme « Bases de données » en « bases-de-donnees ».
     * Sert aux URL propres : /categories/bases-de-donnees
     */
    private static function slug(string $nom): string
    {
        $accents = [
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'à' => 'a', 'â' => 'a', 'ä' => 'a',
            'ô' => 'o', 'ö' => 'o',
            'î' => 'i', 'ï' => 'i',
            'û' => 'u', 'ù' => 'u', 'ü' => 'u',
            'ç' => 'c', 'œ' => 'oe',
        ];

        // mbstring n'est pas garanti sur tous les serveurs (il l'est sur
        // WAMP, mais pas partout) : on teste sa présence avant de l'appeler.
        // Une dépendance non vérifiée = une page blanche en production.
        $minuscules = function_exists('mb_strtolower')
            ? mb_strtolower($nom, 'UTF-8')
            : strtolower($nom);

        $texte = strtr($minuscules, $accents);
        $texte = preg_replace('/[^a-z0-9]+/', '-', $texte) ?? '';

        return trim($texte, '-');
    }
}
