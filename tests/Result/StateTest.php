<?php

declare(strict_types=1);

namespace SergeyAPavlov\PhpForkJoin\Tests\Result;

use SergeyAPavlov\PhpForkJoin\Result\State;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class StateTest extends TestCase
{
    public function testBackedValues(): void
    {
        self::assertSame('pending', State::Pending->value);
        self::assertSame('succeeded', State::Succeeded->value);
        self::assertSame('failed', State::Failed->value);
    }

    /**
     * @return iterable<string, array{State, bool}>
     */
    public static function settledProvider(): iterable
    {
        yield 'pending' => [State::Pending, false];
        yield 'succeeded' => [State::Succeeded, true];
        yield 'failed' => [State::Failed, true];
    }

    #[DataProvider('settledProvider')]
    public function testIsSettled(State $state, bool $expected): void
    {
        self::assertSame($expected, $state->isSettled());
    }
}
