<?php

/**
 * =====================================================================
 *  App\Controller\CategorieController
 * ---------------------------------------------------------------------
 *  index() : la liste des 10 catégories           -> GET /categories
 *  show()  : les quiz d'une catégorie            -> GET /categories/{slug}
 *
 *  Le contrôleur orchestre, il ne contient ni SQL ni HTML.
 * =====================================================================
 */

declare(strict_types=1);

namespace App\Controller;

use App\Core\View;
use App\Model\Categorie;
use App\Model\Quiz;

final class CategorieController
{
    public function index(): void
    {
        $categories = Categorie::toutes();

        View::render('categories/index', [
            'title'        => 'Catégories',
            'categories'   => $categories,
            'nombreQuiz'   => array_sum(array_column($categories, 'quiz')),
        ]);
    }

    /**
     * @param string $slug valeur capturée par la route /categories/{slug}
     */
    public function show(string $slug): void
    {
        $categorie = self::trouverCategorie($slug);

        if ($categorie === null) {
            http_response_code(404);
            View::render('404', ['title' => 'Catégorie introuvable']);

            return;
        }

        $quiz = Quiz::parCategorie($categorie['nom']);

        View::render('categories/show', [
            'title'     => $categorie['nom'],
            'categorie' => $categorie,
            'quiz'      => $quiz,
        ]);
    }

    /**
     * Retrouve une catégorie à partir de son slug.
     * Le slug est calculé à partir du nom (« Bases de données » ->
     * « bases-de-donnees ») : on repasse donc par la liste complète.
     *
     * @return array{nom: string, slug: string, couleur: string, icone: string, quiz: int}|null
     */
    private static function trouverCategorie(string $slug): ?array
    {
        foreach (Categorie::toutes() as $categorie) {
            if ($categorie['slug'] === $slug) {
                return $categorie;
            }
        }

        return null;
    }
}
