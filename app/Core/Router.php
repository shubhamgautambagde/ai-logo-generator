<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Explicit route table. Routes separate reads (GET) from state changes
 * (POST/PATCH/DELETE). Unsafe methods require a CSRF token unless a route opts
 * out (e.g. payment webhooks with their own signature verification).
 */
class Router
{
    public array $routes = [];

    public function add(string $method, string $path, $handler, array $opts = []): void
    {
        $this->routes[] = compact('method', 'path', 'handler', 'opts');
    }

    public function get(string $path, $handler, array $opts = []): void
    {
        $this->add('GET', $path, $handler, $opts);
    }

    public function post(string $path, $handler, array $opts = []): void
    {
        $this->add('POST', $path, $handler, $opts);
    }

    public function patch(string $path, $handler, array $opts = []): void
    {
        $this->add('PATCH', $path, $handler, $opts);
    }

    public function delete(string $path, $handler, array $opts = []): void
    {
        $this->add('DELETE', $path, $handler, $opts);
    }

    public function dispatch(Request $req): void
    {
        $matched = false;
        foreach ($this->routes as $route) {
            if ($route['method'] !== 'ANY' && $route['method'] !== $req->method) {
                continue;
            }
            $pattern = preg_replace('#\{([a-zA-Z_]+)\}#', '(?<$1>[^/]+)', trim($route['path'], '/'));
            if (!preg_match('#^' . $pattern . '$#', trim($req->path, '/'), $matches)) {
                continue;
            }
            $matched = true;
            $params = [];
            foreach ($matches as $key => $value) {
                if (is_string($key)) {
                    $params[$key] = $value;
                }
            }

            foreach (($route['opts']['middleware'] ?? []) as $middleware) {
                $class = 'App\\Middleware\\' . $middleware;
                ([$class, 'handle'])($req);
            }

            if (!in_array($req->method, ['GET', 'HEAD', 'OPTIONS'], true) && ($route['opts']['csrf'] ?? true)) {
                Session::checkCsrf();
            }

            $handler = $route['handler'];
            $response = null;
            if (is_array($handler)) {
                [$class, $method] = $handler;
                $controller = new $class();
                $response = $controller->$method($req, $params);
            } elseif (is_callable($handler)) {
                $response = $handler($req, $params);
            }

            if (!$response instanceof Response) {
                $response = Response::make('', 200);
            }
            $response->send();
            return;
        }

        if (!$matched) {
            if (!headers_sent()) {
                http_response_code(404);
            }
            Response::view('errors/404', ['title' => 'Page not found'], 'minimal')->send();
        }
    }
}
