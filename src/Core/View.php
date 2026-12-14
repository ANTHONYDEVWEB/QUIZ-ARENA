<?php

/**
 * =====================================================================
 *  App\Core\View — rendu des pages
 * ---------------------------------------------------------------------
 *  Principe : le contrôleur prépare des DONNÉES, la vue les AFFICHE.
 *
 *      View::render('home', ['title' => 'Accueil', 'quiz' => $quiz]);
 *
 *  La vue reçoit les variables puis son contenu est injecté dans le
 *  gabarit commun (layout.php : en-tête, menu, pied de page).
 *
 *  POURQUOI bufferiser (ob_start) ?
 *    On capture le HTML de la vue dans une variable avant de l'envoyer,
 *    ce qui permet de l'insérer proprement au milieu du layout.
 * =====================================================================
 */

declare(strict_types=1);

namespace App\Core;

final class View
{
    public static function render(string $template, array $data = []): void
    {
        // EXTR_SKIP : une variable nommée "template" ou "data" dans le
        // tableau ne peut pas écraser nos variables internes (sécurité).
        extract($data, EXTR_SKIP);

        $viewFile = BASE_PATH . '/src/View/' . $template . '.php';

        if (!is_file($viewFile)) {
            http_response_code(500);
            echo 'Vue introuvable : ' . htmlspecialchars($template, ENT_QUOTES, 'UTF-8');

            return;
        }

        ob_start();
        require $viewFile;
        $content = (string) ob_get_clean();

        $title = $data['title'] ?? 'Quiz Arena';

        require BASE_PATH . '/src/View/layout.php';
    }

    /**
     * Raccourci d'échappement à utiliser dans TOUTES les vues.
     * Protège contre le XSS : une chaîne contenant <script> est affichée
     * comme du texte, pas exécutée par le navigateur.
     */
    public static function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}
