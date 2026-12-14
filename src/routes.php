<?php

/**
 * =====================================================================
 *  QUIZ ARENA — table de routage
 * ---------------------------------------------------------------------
 *  Une ligne = une URL + une action.
 *  C'est le seul fichier à modifier pour ajouter une page.
 *
 *  Forme : $router->get('/chemin', [NomDeClasse::class, 'methode']);
 * =====================================================================
 */

declare(strict_types=1);

use App\Controller\AuthController;
use App\Controller\DashboardController;
use App\Controller\HomeController;
use App\Core\Router;

/** @var Router $router */

// ---------------------------------------------------------------------
//  Pages publiques
// ---------------------------------------------------------------------
$router->get('/', [HomeController::class, 'index']);

// ---------------------------------------------------------------------
//  Authentification
//  Règle : les formulaires s'affichent en GET, les traitements en POST.
//  Un traitement en GET se rejoue au rafraîchissement et peut être
//  déclenché par un simple lien depuis un autre site.
// ---------------------------------------------------------------------
$router->get('/inscription', [AuthController::class, 'inscriptionForm']);
$router->post('/inscription', [AuthController::class, 'inscription']);

$router->get('/connexion', [AuthController::class, 'connexionForm']);
$router->post('/connexion', [AuthController::class, 'connexion']);

$router->post('/deconnexion', [AuthController::class, 'deconnexion']);

// ---------------------------------------------------------------------
//  Espace connecté
// ---------------------------------------------------------------------
$router->get('/tableau-de-bord', [DashboardController::class, 'index']);

// ---------------------------------------------------------------------
//  À venir :
//    $router->get('/categories',   [CategorieController::class, 'index']);
//    $router->get('/classement',   [LeaderboardController::class, 'index']);
//    $router->get('/quiz/{slug}',  [QuizController::class, 'show']);
// ---------------------------------------------------------------------
