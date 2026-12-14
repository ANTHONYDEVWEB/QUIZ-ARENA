<?php

/**
 * =====================================================================
 *  App\Controller\HomeController — page d'accueil
 * ---------------------------------------------------------------------
 *  Le contrôleur ne fait QUE trois choses :
 *    1. demander les données au modèle  → Categorie::toutes()
 *    2. les préparer
 *    3. appeler la vue                  → View::render('home', ...)
 *
 *  Il n'écrit aucun SQL et aucun HTML.
 * =====================================================================
 */

declare(strict_types=1);

namespace App\Controller;

use App\Core\View;
use App\Model\Categorie;
use Throwable;

final class HomeController
{
    public function index(): void
    {
        $erreur = null;

        try {
            $categories = Categorie::toutes();
            $statistiques = Categorie::statistiques();
        } catch (Throwable $e) {
            // Dégradation gracieuse : si MySQL est arrêté, on affiche
            // la liste des catégories sans compteurs plutôt qu'une page
            // blanche. L'erreur technique reste dans les logs PHP.
            error_log('[HomeController] ' . $e->getMessage());

            $categories   = Categorie::parDefaut();
            $statistiques = [
                'categories' => count($categories),
                'quiz'       => 0,
                'questions'  => 0,
            ];
            $erreur = 'Les données n\'ont pas pu être chargées depuis la base.';
        }

        View::render('home', [
            'title'        => 'Accueil',
            'categories'   => $categories,
            'statistiques' => $statistiques,
            'erreur'       => $erreur,
        ]);
    }
}
