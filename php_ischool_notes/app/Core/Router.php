<?php

declare(strict_types=1);

namespace ISchoolNotes\Core;

final class Router
{
    private array $routes = [];

    public function get(string $path, callable|array $handler, array $middleware = []): void
    {
        $this->add('GET', $path, $handler, $middleware);
    }

    public function post(string $path, callable|array $handler, array $middleware = []): void
    {
        $this->add('POST', $path, $handler, $middleware);
    }

    public function add(string $method, string $path, callable|array $handler, array $middleware = []): void
    {
        $this->routes[] = [
            'method' => strtoupper($method),
            'path' => $path,
            'handler' => $handler,
            'middleware' => $middleware,
        ];
    }

    public function dispatch(Request $request, App $app): void
    {
        foreach ($this->routes as $route) {
            $params = $this->match($route, $request);
            if ($params === null) {
                continue;
            }

            foreach ($route['middleware'] as $middleware) {
                $result = $middleware($request, $app);
                if ($result === false) {
                    return;
                }
            }

            $this->call($route['handler'], $request, $app, $params);
            return;
        }

        Response::html(View::render('errors/404', [], 'layouts/auth'), 404);
    }

    private function match(array $route, Request $request): ?array
    {
        if ($route['method'] !== $request->method()) {
            return null;
        }

        $routePath = $route['path'] === '/' ? '/' : rtrim($route['path'], '/');
        $pattern = preg_replace('#\{([a-zA-Z_][a-zA-Z0-9_]*)\}#', '(?P<$1>[^/]+)', $routePath);
        $pattern = '#^' . (string) $pattern . '$#';
        $path = $request->path() === '/' ? '/' : rtrim($request->path(), '/');

        if (! preg_match($pattern, $path, $matches)) {
            return null;
        }

        return array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
    }

    private function call(callable|array $handler, Request $request, App $app, array $params): void
    {
        if (is_array($handler)) {
            [$class, $method] = $handler;
            $controller = new $class($app);
            $controller->{$method}($request, ...array_values($params));
            return;
        }

        $handler($request, $app, ...array_values($params));
    }
}
