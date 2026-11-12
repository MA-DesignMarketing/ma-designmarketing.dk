<?php
declare(strict_types=1);

namespace App\Core;

final class Router
{
    private array $routes = [];

    public function add(string $method, string $path, callable $handler, array $middleware = []): void
    {
        $this->routes[] = [$method, $path, $handler, $middleware];
    }

    public function dispatch(Request $request): void
    {
        $pathMatched = false;
        $allowed = [];
        foreach ($this->routes as [$method, $path, $handler, $middleware]) {
            $pattern = preg_replace('/\\\{[a-zA-Z_]+\\\}/', '([^/]+)', preg_quote($path, '~'));
            if (!preg_match('~^' . $pattern . '$~D', $request->path(), $matches)) {
                continue;
            }
            $pathMatched = true;
            $allowed[] = $method;
            if ($request->method() !== $method) {
                continue;
            }
            foreach ($middleware as $guard) {
                (new $guard())->handle($request);
            }
            array_shift($matches);
            $handler($request, ...$matches);
            return;
        }
        if ($pathMatched) { header('Allow: ' . implode(', ', array_unique($allowed))); }
        Response::error($pathMatched ? 405 : 404);
    }
}
