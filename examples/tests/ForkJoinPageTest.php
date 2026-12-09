<?php

declare(strict_types=1);

namespace Acme\Fj\Examples\Tests;

use Acme\Fj\Examples\App;
use Acme\Fj\Examples\Controller\ForkJoinController;
use PHPUnit\Framework\TestCase;

final class ForkJoinPageTest extends TestCase
{
    public function testPageRendersSettledResults(): void
    {
        $html = (new ForkJoinController())->index();

        self::assertStringContainsString('Fork-Join: обработка сегментов', $html);
        self::assertStringContainsString('seg-0', $html);
        self::assertStringContainsString('succeeded', $html);
        self::assertStringContainsString('seg-broken', $html);
        self::assertStringContainsString('failed', $html);
    }

    public function testPageShowsAggregatedFailures(): void
    {
        $html = (new ForkJoinController())->index();

        self::assertStringContainsString('class="failures"', $html);
        self::assertStringContainsString('Сегмент пуст', $html);
    }

    public function testPageShowsTotalAndRepositoryCount(): void
    {
        $html = (new ForkJoinController())->index();

        // 1+2+3+4 + 5+6 + 7+8+9 = 45, упавший сегмент не учитывается.
        self::assertStringContainsString('Сумма успешных сегментов: <strong>45</strong>', $html);
        self::assertStringContainsString('Результатов в репозитории: <strong>4</strong>', $html);
    }

    public function testRouteIsWiredIntoDemoApp(): void
    {
        $app = new App();
        $app->get('/fork-join', [(new ForkJoinController()), 'index']);

        [$status, $body] = $app->handle('GET', '/fork-join');

        self::assertSame(200, $status);
        self::assertStringContainsString('Fork-Join', $body);
    }
}
