<?php

/**
 * =====================================================================
 *  QUIZ ARENA — index.php
 *  CONTRÔLEUR FRONTAL : toutes les requêtes passent par ici.
 * ---------------------------------------------------------------------
 *  Rôle : charger la configuration, brancher l'autoload, démarrer la
 *  session, puis laisser le routeur choisir le bon contrôleur.
 *
 *  Avantages :
 *    - un seul point d'entrée = un seul endroit pour la sécurité
 *    - les URL sont propres (/categories et non /page.php?p=categories)
 *    - aucune classe n'est chargée inutilement (autoload)
 * =====================================================================
 */

declare(strict_types=1);

// ---------------------------------------------------------------------
//  1. Chemins de base
// ---------------------------------------------------------------------
define('BASE_PATH', __DIR__);

// BASE_URL = le sous-dossier dans lequel tourne le projet.
//   http://localhost/quiz-arena/  ->  /quiz-arena
//   http://quiz-arena.test/       ->  (vide)
// Indispensable pour que le CSS se charge correctement dans les deux cas.
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
$baseUrl   = ($scriptDir === '/' || $scriptDir === '.') ? '' : rtrim($scriptDir, '/');
define('BASE_URL', $baseUrl);

// ---------------------------------------------------------------------
//  2. Configuration
// ---------------------------------------------------------------------
$configFile = BASE_PATH . '/config/config.php';

if (!is_file($configFile)) {
    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    ?>
    <!DOCTYPE html>
    <html lang="fr">
    <head><meta charset="utf-8"><title>Configuration manquante</title></head>
    <body style="font-family:system-ui,sans-serif;max-width:640px;margin:80px auto;padding:0 24px">
        <h1>⚙️ Configuration manquante</h1>
        <p>Le fichier <code>config/config.php</code> n'existe pas encore.</p>
        <p>Depuis le dossier du projet :</p>
        <pre style="background:#f4f4f4;padding:12px;border-radius:8px">copy config\config.example.php config\config.php</pre>
        <p>Puis renseigne tes identifiants MySQL dans ce fichier.</p>
    </body>
    </html>
    <?php
    exit;
}

$config = require $configFile;

// ---------------------------------------------------------------------
//  3. Affichage des erreurs selon l'environnement
// ---------------------------------------------------------------------
if (($config['app']['debug'] ?? false) === true) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(E_ALL & ~E_DEPRECATED);
    // En production, les erreurs partent dans un fichier de log,
    // jamais dans la page (une erreur SQL révèle la structure de la base).
    ini_set('log_errors', '1');
    ini_set('error_log', BASE_PATH . '/storage/logs/php-error.log');
}

// ---------------------------------------------------------------------
//  4. Autoload (PSR-4 simplifié, sans Composer)
//  La classe App\Core\Router est cherchée dans src/Core/Router.php
// ---------------------------------------------------------------------
spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';

    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relative = substr($class, strlen($prefix));
    $file     = BASE_PATH . '/src/' . str_replace('\\', '/', $relative) . '.php';

    if (is_file($file)) {
        require $file;
    }
});

// ---------------------------------------------------------------------
//  5. Session
// ---------------------------------------------------------------------
App\Core\Session::start();

// ---------------------------------------------------------------------
//  6. Routage
// ---------------------------------------------------------------------
$router = new App\Core\Router();

// Les routes sont déclarées dans un fichier séparé : la table de
// routage reste lisible, séparée de la mécanique.
require BASE_PATH . '/src/routes.php';

// On retire le sous-dossier de l'URI pour ne comparer que le chemin utile.
//   /quiz-arena/categories  ->  /categories
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';

if (BASE_URL !== '' && str_starts_with($uri, BASE_URL)) {
    $uri = substr($uri, strlen(BASE_URL));
}

// ---------------------------------------------------------------------
//  7. Exécution protégée
//  Sans ce filet, une exception non interceptée afficherait un message
//  PHP brut : chemin du fichier, requête SQL, identifiants parfois.
//  En production (debug = false), on renvoie une page neutre et on
//  garde le détail technique dans les journaux du serveur.
// ---------------------------------------------------------------------
try {
    $router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $uri === '' ? '/' : $uri);
} catch (Throwable $e) {
    error_log(sprintf(
        '[QuizArena] %s dans %s ligne %d',
        $e->getMessage(),
        $e->getFile(),
        $e->getLine()
    ));

    http_response_code(500);

    if (($config['app']['debug'] ?? false) === true) {
        echo '<pre style="padding:16px;background:#111;color:#f66;overflow:auto">'
            . htmlspecialchars((string) $e, ENT_QUOTES, 'UTF-8')
            . '</pre>';
    } else {
        \App\Core\View::render('500', ['title' => 'Erreur serveur']);
    }
}
