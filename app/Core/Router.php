<?php
/**
 * Lightweight router with named parameters ({id}) and per-route middleware.
 * Routes map HTTP method + path pattern to [ControllerClass, method].
 */

declare(strict_types=1);

namespace App\Core;

final class Router
{
    /** @var array<int,array{method:string,pattern:string,regex:string,handler:mixed,middleware:array<int,string>}> */
    private array $routes = [];

    public function add(string $method, string $pattern, array|callable $handler, array $middleware = []): void
    {
        $pattern = '/' . trim($pattern, '/');
        $regex = preg_replace('#\{([a-zA-Z_][a-zA-Z0-9_]*)\}#', '(?P<$1>[^/]+)', $pattern);
        $regex = '#^' . $regex . '$#';
        $this->routes[] = [
            'method'     => strtoupper($method),
            'pattern'    => $pattern,
            'regex'      => $regex,
            'handler'    => $handler,
            'middleware' => $middleware,
        ];
    }

    public function get(string $p, array|callable $h, array $m = []): void    { $this->add('GET', $p, $h, $m); }
    public function post(string $p, array|callable $h, array $m = []): void   { $this->add('POST', $p, $h, $m); }
    public function put(string $p, array|callable $h, array $m = []): void    { $this->add('PUT', $p, $h, $m); }
    public function delete(string $p, array|callable $h, array $m = []): void { $this->add('DELETE', $p, $h, $m); }

    /**
     * Match and dispatch. Returns the string produced by the handler, or null on 404.
     */
    public function dispatch(Request $request): ?string
    {
        $uri = $request->uri();
        $method = $request->method();
        $methodMatchedPath = false;

        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $uri, $matches)) {
                continue;
            }
            $methodMatchedPath = true;
            if ($route['method'] !== $method) {
                continue;
            }

            $params = [];
            foreach ($matches as $key => $value) {
                if (!is_int($key)) {
                    $params[$key] = $value;
                }
            }

            // Run middleware.
            foreach ($route['middleware'] as $mw) {
                Middleware::run($mw, $request);
            }

            return $this->invoke($route['handler'], $request, $params);
        }

        if ($methodMatchedPath) {
            Response::abort(405, 'Method not allowed.');
        }
        return null;
    }

    private function invoke(array|callable $handler, Request $request, array $params): string
    {
        if (is_callable($handler)) {
            return (string) $handler($request, $params);
        }
        [$class, $action] = $handler;
        /** @var Controller $controller */
        $controller = new $class($request);
        return (string) $controller->$action($params);
    }
}
