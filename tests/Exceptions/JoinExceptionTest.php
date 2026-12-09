<?php

declare(strict_types=1);

namespace Acme\Fj\Tests\Exceptions;

use Acme\Fj\Exceptions\ForkJoinException;
use Acme\Fj\Exceptions\JoinException;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class JoinExceptionTest extends TestCase
{
    public function testRequiresAtLeastOneFailure(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new JoinException([]);
    }

    public function testAggregatesFailuresAndMessage(): void
    {
        $first = new RuntimeException('boom');
        $second = new RuntimeException('bang');

        $exception = new JoinException(['a' => $first, 'b/c' => $second]);

        self::assertInstanceOf(ForkJoinException::class, $exception);
        self::assertSame(['a' => $first, 'b/c' => $second], $exception->failures);
        self::assertTrue($exception->hasFailures());
        self::assertSame($first, $exception->getPrevious());
        self::assertSame(
            'Fork join failed for 2 task(s): "a" (boom); "b/c" (bang)',
            $exception->getMessage()
        );
    }
}
