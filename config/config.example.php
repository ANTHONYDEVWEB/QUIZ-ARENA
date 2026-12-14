<?php
/**
 * =====================================================================
 *  QUIZ ARENA — Modèle de configuration
 * ---------------------------------------------------------------------
 *  CE FICHIER EST PUBLIÉ SUR GITHUB : il ne contient AUCUN secret.
 *
 *  Utilisation :
 *    1. Copier ce fichier en  config/config.php
 *    2. Renseigner les valeurs locales dans config.php
 *    3. Ne JAMAIS commiter config.php (il est dans .gitignore)
 *
 *  Sous Windows (invite de commandes, depuis la racine du projet) :
 *      copy config\config.example.php config\config.php
 * =====================================================================
 */

declare(strict_types=1);

return [
    // -----------------------------------------------------------------
    //  Base de données locale (WAMP)
    // -----------------------------------------------------------------
    'db' => [
        // 127.0.0.1 plutôt que "localhost" : force le passage par TCP.
        // Avec "localhost", MySQL peut basculer sur une socket Unix/pipe,
        // ce qui provoque des erreurs de connexion déroutantes sous WAMP.
        'host'    => '127.0.0.1',
        'port'    => 3306,
        'name'    => 'quiz_arena',

        // WAMP crée l'utilisateur "root" SANS mot de passe par défaut.
        // En production, on crée un utilisateur dédié avec des droits
        // limités (SELECT, INSERT, UPDATE, DELETE) — jamais root.
        'user'    => 'root',
        'pass'    => '',

        'charset' => 'utf8mb4',
    ],

    // -----------------------------------------------------------------
    //  Application
    // -----------------------------------------------------------------
    'app' => [
        // true  = affiche les erreurs détaillées (développement)
        // false = écran neutre (production) : ne jamais exposer une
        //         erreur SQL à un visiteur, elle révèle la structure.
        'debug' => true,

        'name'  => 'Quiz Arena',
    ],
];
