<?php

declare(strict_types=1);

namespace SergeyAPavlov\PhpForkJoin\Examples;

/**
 * Demo router. Not part of the library.
 */
final class App
{
    /** @var array<string, callable> */
    private array $routes = [];

    public function get(string $path, callable $handler): void
    {
        $this->routes['GET ' . $path] = $handler;
    }

    public function post(string $path, callable $handler): void
    {
        $this->routes['POST ' . $path] = $handler;
    }

    /**
     * @param array<string, mixed> $query
     * @return array{0: int, 1: string} HTTP status and response body
     */
    public function handle(string $method, string $path, array $query = []): array
    {
        $key = strtoupper($method) . ' ' . ('/' . trim($path, '/'));

        if (isset($this->routes[$key])) {
            return [200, (string) ($this->routes[$key])($query)];
        }

        return [404, 'Not Found'];
    }
}
