<?php

declare(strict_types=1);

use Acme\Fj\Examples\App;
use Acme\Fj\Examples\Controller\ForkJoinController;
use Acme\Fj\Examples\Controller\HomeController;

require __DIR__ . '/../../vendor/autoload.php';

$app = new App();

$home = new HomeController();
$app->get('/', [$home, 'index']);

$forkJoin = new ForkJoinController();
$app->get('/fork-join', [$forkJoin, 'index']);

[$status, $body] = $app->handle(
    $_SERVER['REQUEST_METHOD'] ?? 'GET',
    parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/',
    $_GET
);

http_response_code($status);
header('Content-Type: text/html; charset=utf-8');
echo $body;