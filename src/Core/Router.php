<?php

/**
 * =====================================================================
 *  App\Core\Router — routage des URL
 * ---------------------------------------------------------------------
 *  Une route = une URL + une action à exécuter.
 *
 *      $router->get('/',        [HomeController::class, 'index']);
 *      $router->post('/login',  [AuthController::class, 'login']);
 *
 *  Si aucune route ne correspond : réponse 404, pas une page blanche.
 * =====================================================================
 */

declare(strict_types=1);

namespace App\Core;

final class Router
{
    /**
     * Table de routage : $routes['GET']['/categories'] = [Classe, méthode]
     *
     * @var array<string, array<string, callable|array{0: class-string, 1: string}>>
     */
    private array $routes = [];

    public function get(string $path, callable|array $handler): self
    {
        $this->routes['GET'][self::normalize($path)] = $handler;

        return $this;
    }

    public function post(string $path, callable|array $handler): self
    {
        $this->routes['POST'][self::normalize($path)] = $handler;

        return $this;
    }

    /**
     * Uniformise un chemin : "categories", "/categories/" et "/categories"
     * deviennent tous "/categories". Une seule forme en mémoire.
     */
    private static function normalize(string $path): string
    {
        return '/' . trim($path, '/');
    }

    /**
     * Cherche la route correspondante et exécute l'action.
     */
    public function dispatch(string $method, string $uri): void
    {
        $uri     = self::normalize($uri);
        $handler = $this->routes[$method][$uri] ?? null;

        if ($handler === null) {
            http_response_code(404);
            View::render('404', ['title' => 'Page introuvable']);

            return;
        }

        // Cas 1 : [NomDeClasse::class, 'nomDeMethode']
        if (is_array($handler)) {
            [$class, $action] = $handler;
            (new $class())->{$action}();

            return;
        }

        // Cas 2 : une simple fonction (utile pour les pages statiques)
        $handler();
    }
}
