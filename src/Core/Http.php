<?php

/**
 * =====================================================================
 *  App\Core\Http — utilitaires HTTP
 * ---------------------------------------------------------------------
 *  Une redirection doit TOUJOURS être suivie d'un exit : sans lui,
 *  PHP continue d'exécuter la suite du script, et le code situé après
 *  la redirection s'exécute quand même.
 * =====================================================================
 */

declare(strict_types=1);

namespace App\Core;

final class Http
{
    /**
     * Redirige vers un chemin interne du site, puis arrête le script.
     *
     * BASE_URL est ajouté automatiquement : on écrit '/connexion' et non
     * '/quiz-arena/connexion', ce qui garde le code indépendant du
     * sous-dossier d'installation.
     */
    public static function redirect(string $chemin): void
    {
        if (!headers_sent()) {
            header('Location: ' . BASE_URL . $chemin, true, 302);
        }

        exit;
    }
}
