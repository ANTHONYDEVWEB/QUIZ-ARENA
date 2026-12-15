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

use App\Controller\AdminController;
use App\Controller\AuthController;
use App\Controller\CategorieController;
use App\Controller\DashboardController;
use App\Controller\HomeController;
use App\Controller\LeaderboardController;
use App\Controller\QuizController;
use App\Core\Router;

/** @var Router $router */

// ---------------------------------------------------------------------
//  Pages publiques
// ---------------------------------------------------------------------
$router->get('/', [HomeController::class, 'index']);

$router->get('/categories', [CategorieController::class, 'index']);
$router->get('/categories/{slug}', [CategorieController::class, 'show']);

$router->get('/classement', [LeaderboardController::class, 'index']);
$router->get('/classement/quiz/{id}', [LeaderboardController::class, 'parQuiz']);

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
//  Moteur de quiz
//  Toute action qui modifie quelque chose passe en POST :
//  recharger la page ne rejoue donc jamais une réponse.
// ---------------------------------------------------------------------
$router->get('/quiz/{id}', [QuizController::class, 'jouer']);
$router->post('/quiz/{id}/repondre', [QuizController::class, 'repondre']);
$router->post('/quiz/{id}/suivant', [QuizController::class, 'suivant']);

$router->get('/resultat/{id}', [QuizController::class, 'resultat']);

// ---------------------------------------------------------------------
//  Administration (rôle 'admin' obligatoire)
// ---------------------------------------------------------------------
$router->get('/admin', [AdminController::class, 'index']);
$router->post('/admin/utilisateur/{id}/role', [AdminController::class, 'changerRole']);
$router->post('/admin/utilisateur/{id}/mot-de-passe', [AdminController::class, 'reinitialiserMotDePasse']);
$router->post('/admin/utilisateur/{id}/supprimer', [AdminController::class, 'supprimer']);
