<?php

/**
 * =====================================================================
 *  App\Core\Router — routage des URL (avec paramètres)
 * ---------------------------------------------------------------------
 *  Deux formes de routes :
 *
 *      $router->get('/categories',          [CategorieController::class, 'index']);
 *      $router->get('/categories/{slug}',   [CategorieController::class, 'show']);
 *      $router->get('/quiz/{id}',           [QuizController::class, 'show']);
 *
 *  {slug} et {id} sont des PARAMÈTRES : ils captent un segment d'URL et
 *  sont transmis à la méthode du contrôleur, dans l'ordre de déclaration.
 *
 *  Exemple : GET /categories/html-css
 *      -> CategorieController::show('html-css')
 *
 *  Les parties fixes du chemin sont échappées (preg_quote) : un chemin
 *  contenant un point ou un tiret ne casse pas l'expression régulière.
 * =====================================================================
 */

declare(strict_types=1);

namespace App\Core;

final class Router
{
    /**
     * @var array<string, array<int, array{regex: string, params: list<string>, handler: callable|array{0: class-string, 1: string}}>>
     */
    private array $routes = [];

    public function get(string $path, callable|array $handler): self
    {
        $this->routes['GET'][] = self::compile($path, $handler);

        return $this;
    }

    public function post(string $path, callable|array $handler): self
    {
        $this->routes['POST'][] = self::compile($path, $handler);

        return $this;
    }

    /**
     * Transforme '/categories/{slug}' en expression régulière.
     *
     * @return array{regex: string, params: list<string>, handler: callable|array}
     */
    private static function compile(string $path, callable|array $handler): array
    {
        $path   = '/' . trim($path, '/');
        $params = [];
        $regex  = '';
        $offset = 0;

        if (preg_match_all('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', $path, $trouves, PREG_OFFSET_CAPTURE) > 0) {
            foreach ($trouves[0] as $index => $info) {
                $placeholder = $info[0];
                $position    = $info[1];

                // texte fixe avant le paramètre, échappé
                $regex .= preg_quote(substr($path, $offset, $position - $offset), '#');
                // le paramètre capture tout sauf un « / »
                $regex .= '([^/]+)';

                $params[] = $trouves[1][$index][0];
                $offset   = $position + strlen($placeholder);
            }
        }

        $regex .= preg_quote(substr($path, $offset), '#');

        return [
            'regex'   => '#^' . $regex . '$#',
            'params'  => $params,
            'handler' => $handler,
        ];
    }

    public function dispatch(string $method, string $uri): void
    {
        $uri = '/' . trim($uri, '/');

        foreach ($this->routes[$method] ?? [] as $route) {
            if (preg_match($route['regex'], $uri, $captures) === 1) {
                array_shift($captures);

                // rawurldecode : un slug peut arriver encodé (%C3%A9 -> é)
                $arguments = array_map('rawurldecode', $captures);

                $this->executer($route['handler'], $arguments);

                return;
            }
        }

        http_response_code(404);
        View::render('404', ['title' => 'Page introuvable']);
    }

    /**
     * @param callable|array{0: class-string, 1: string} $handler
     * @param list<string> $arguments
     */
    private function executer(callable|array $handler, array $arguments): void
    {
        if (is_array($handler)) {
            [$class, $action] = $handler;
            (new $class())->{$action}(...$arguments);

            return;
        }

        $handler(...$arguments);
    }
}
