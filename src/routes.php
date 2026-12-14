<?php

/**
 * =====================================================================
 *  QUIZ ARENA — table de routage
 * ---------------------------------------------------------------------
 *  Une ligne = une URL + une action.
 *  C'est le seul fichier à modifier pour ajouter une page.
 *
 *  Forme avec paramètre : '/categories/{slug}'
 *    -> le segment est transmis à la méthode du contrôleur
 * =====================================================================
 */

declare(strict_types=1);

use App\Controller\AuthController;
use App\Controller\CategorieController;
use App\Controller\DashboardController;
use App\Controller\HomeController;
use App\Core\Router;

/** @var Router $router */

// ---------------------------------------------------------------------
//  Pages publiques
// ---------------------------------------------------------------------
$router->get('/', [HomeController::class, 'index']);

$router->get('/categories', [CategorieController::class, 'index']);
$router->get('/categories/{slug}', [CategorieController::class, 'show']);

// ---------------------------------------------------------------------
//  Authentification
//  Les formulaires s'affichent en GET, les traitements en POST.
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
//    $router->get('/quiz/{id}',   [QuizController::class, 'show']);
//    $router->get('/classement',  [LeaderboardController::class, 'index']);
// ---------------------------------------------------------------------
