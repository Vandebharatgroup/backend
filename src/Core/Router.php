<?php

namespace App\Core;

// Minimal Express-style router: register("GET", "/products/:id", [$ctrl, "show"]),
// optionally with middleware callables run before the handler.
class Router
{
    private array $routes = [];

    public function get(string $path, callable $handler, array $middleware = []): void
    {
        $this->add('GET', $path, $handler, $middleware);
    }

    public function post(string $path, callable $handler, array $middleware = []): void
    {
        $this->add('POST', $path, $handler, $middleware);
    }

    public function put(string $path, callable $handler, array $middleware = []): void
    {
        $this->add('PUT', $path, $handler, $middleware);
    }

    public function delete(string $path, callable $handler, array $middleware = []): void
    {
        $this->add('DELETE', $path, $handler, $middleware);
    }

    private function add(string $method, string $path, callable $handler, array $middleware): void
    {
        $this->routes[] = ['method' => $method, 'path' => $path, 'handler' => $handler, 'middleware' => $middleware];
    }

    // Returns ['handler' => callable, 'middleware' => [...], 'params' => [...]] or null.
    public function match(string $method, string $path): ?array
    {
        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) continue;
            $params = $this->matchPath($route['path'], $path);
            if ($params !== null) {
                return ['handler' => $route['handler'], 'middleware' => $route['middleware'], 'params' => $params];
            }
        }
        return null;
    }

    private function matchPath(string $pattern, string $path): ?array
    {
        $patternParts = array_values(array_filter(explode('/', $pattern), fn($p) => $p !== ''));
        $pathParts = array_values(array_filter(explode('/', $path), fn($p) => $p !== ''));
        if (count($patternParts) !== count($pathParts)) return null;

        $params = [];
        foreach ($patternParts as $i => $part) {
            if (str_starts_with($part, ':')) {
                $params[substr($part, 1)] = urldecode($pathParts[$i]);
            } elseif ($part !== $pathParts[$i]) {
                return null;
            }
        }
        return $params;
    }
}
