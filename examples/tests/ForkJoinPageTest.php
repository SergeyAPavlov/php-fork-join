<?php

declare(strict_types=1);

namespace SergeyAPavlov\PhpForkJoin\Examples\Tests;

use SergeyAPavlov\PhpForkJoin\Examples\App;
use SergeyAPavlov\PhpForkJoin\Examples\Controller\ForkJoinController;
use PHPUnit\Framework\TestCase;

final class ForkJoinPageTest extends TestCase
{
    public function testPageRendersSettledResults(): void
    {
        $html = (new ForkJoinController())->index();

        self::assertStringContainsString('Fork-Join: segment processing', $html);
        self::assertStringContainsString('seg-0', $html);
        self::assertStringContainsString('succeeded', $html);
        self::assertStringContainsString('seg-broken', $html);
        self::assertStringContainsString('failed', $html);
    }

    public function testPageShowsAggregatedFailures(): void
    {
        $html = (new ForkJoinController())->index();

        self::assertStringContainsString('class="failures"', $html);
        self::assertStringContainsString('Segment is empty', $html);
    }

    public function testPageShowsTotalAndRepositoryCount(): void
    {
        $html = (new ForkJoinController())->index();

        // 1+2+3+4 + 5+6 + 7+8+9 = 45; the failed segment is not counted.
        self::assertStringContainsString('Total of successful segments: <strong>45</strong>', $html);
        self::assertStringContainsString('Results in repository: <strong>4</strong>', $html);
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
