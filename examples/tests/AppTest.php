<?php

declare(strict_types=1);

namespace SergeyAPavlov\PhpForkJoin\Examples\Tests;

use SergeyAPavlov\PhpForkJoin\Examples\App;
use PHPUnit\Framework\TestCase;

final class AppTest extends TestCase
{
    public function testHomeRouteReturnsContent(): void
    {
        $app = new App();
        $app->get('/', static fn (): string => 'hello');

        [$status, $body] = $app->handle('GET', '/');

        self::assertSame(200, $status);
        self::assertSame('hello', $body);
    }

    public function testUnknownRouteReturns404(): void
    {
        $app = new App();

        [$status, $body] = $app->handle('GET', '/missing');

        self::assertSame(404, $status);
        self::assertSame('Not Found', $body);
    }

    public function testTrailingSlashIsNormalized(): void
    {
        $app = new App();
        $app->get('/', static fn (): string => 'root');

        [$status] = $app->handle('GET', '///');

        self::assertSame(200, $status);
    }
}