<?php

namespace App\Core;

class Router
{
    private array $routes = [];

    public function add(string $method, string $path, callable|array $handler): void
    {
        $this->routes[] = [
            'method' => strtoupper($method),
            'path' => $path,
            'handler' => $handler,
        ];
    }

    public function dispatch(string $method, string $uri): void
    {
        $cleanUri = rtrim($uri, '/') ?: '/';

        foreach ($this->routes as $route) {
            if ($route['method'] !== strtoupper($method)) {
                continue;
            }

            $pattern = preg_replace('#\{[a-zA-Z_]+\}#', '([^/]+)', $route['path']);
            $normalizedRoutePath = rtrim($pattern, '/') ?: '/';
            $pattern = '#^' . $normalizedRoutePath . '$#';

            if (preg_match($pattern, $cleanUri, $matches) !== 1) {
                continue;
            }

            array_shift($matches);
            $handler = $route['handler'];

            if (is_array($handler)) {
                [$class, $action] = $handler;
                $instance = new $class();
                $instance->{$action}(...$matches);
                return;
            }

            $handler(...$matches);
            return;
        }

        http_response_code(404);
        include BASE_PATH . 'app/Views/errors/404.php';
        exit;
    }
}
