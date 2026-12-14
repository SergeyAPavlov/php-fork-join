<?php

declare(strict_types=1);

namespace SergeyAPavlov\PhpForkJoin\Examples\Controller;

final class HomeController
{
    public function index(): string
    {
        return $this->render('home', [
            'title' => 'Welcome',
            'message' => 'The PHP application is up and running.',
        ]);
    }

    /**
     * @param array<string, mixed> $data
     */
    private function render(string $template, array $data = []): string
    {
        $file = __DIR__ . '/../../templates/' . $template . '.php';

        extract($data, EXTR_SKIP);
        ob_start();
        require $file;

        return (string) ob_get_clean();
    }
}
