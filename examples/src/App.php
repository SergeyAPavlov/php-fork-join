<?php

declare(strict_types=1);

namespace Acme\Fj\Examples;

/**
 * Демонстрационный роутер. Частью библиотеки не является.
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
     * @return array{0: int, 1: string} HTTP-статус и тело ответа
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