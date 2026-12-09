<?php

declare(strict_types=1);

namespace SergeyAPavlov\PhpForkJoin\Tests\Result;

use SergeyAPavlov\PhpForkJoin\Result\ForkKey;
use SergeyAPavlov\PhpForkJoin\Result\Result;
use SergeyAPavlov\PhpForkJoin\Result\Results;
use LogicException;
use OutOfBoundsException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ResultsTest extends TestCase
{
    public function testCountAndIteration(): void
    {
        $a = Result::succeeded(ForkKey::of('a'), 1);
        $b = Result::failed(ForkKey::of('b'), new RuntimeException('boom'));
        $results = new Results($a, $b);

        self::assertCount(2, $results);

        $iterated = [];

        foreach ($results as $path => $result) {
            $iterated[$path] = $result;
        }

        self::assertSame(['a' => $a, 'b' => $b], $iterated);
    }

    public function testGetByKeyAndByPath(): void
    {
        $key = ForkKey::root('app')->child('user');
        $result = Result::succeeded($key, 'u');
        $results = new Results($result);

        self::assertSame($result, $results->get($key));
        self::assertSame($result, $results->get('app/user'));
        self::assertTrue($results->has($key));
        self::assertTrue($results->has('app/user'));
        self::assertFalse($results->has('app/missing'));
    }

    public function testGetThrowsForUnknownKey(): void
    {
        $results = new Results();

        $this->expectException(OutOfBoundsException::class);
        $results->get('missing');
    }

    public function testDuplicatePathsKeepLastResult(): void
    {
        $first = Result::succeeded(ForkKey::of('a'), 1);
        $second = Result::succeeded(ForkKey::of('a'), 2);
        $results = new Results($first, $second);

        self::assertCount(1, $results);
        self::assertSame($second, $results->get('a'));
    }

    public function testValuesReturnsOnlySuccesses(): void
    {
        $results = new Results(
            Result::succeeded(ForkKey::of('a'), 1),
            Result::failed(ForkKey::of('b'), new RuntimeException('boom')),
            Result::pending(ForkKey::of('c')),
        );

        self::assertSame(['a' => 1], $results->values());
    }

    public function testFailuresReturnsOriginalErrors(): void
    {
        $error = new RuntimeException('boom');
        $results = new Results(
            Result::succeeded(ForkKey::of('a'), 1),
            Result::failed(ForkKey::of('b'), $error),
        );

        self::assertSame(['b' => $error], $results->failures());
        self::assertTrue($results->hasFailures());
    }

    public function testHasFailuresIsFalseWithoutFailedResults(): void
    {
        $results = new Results(Result::succeeded(ForkKey::of('a'), 1));

        self::assertFalse($results->hasFailures());
        self::assertSame([], $results->failures());
    }

    public function testUnwrapReturnsValuesWhenNoFailures(): void
    {
        $results = new Results(
            Result::succeeded(ForkKey::of('a'), 1),
            Result::succeeded(ForkKey::of('b'), 2),
        );

        self::assertSame(['a' => 1, 'b' => 2], $results->unwrap());
    }

    public function testUnwrapThrowsJoinExceptionWithAllFailures(): void
    {
        $first = new RuntimeException('boom');
        $second = new LogicException('bang');

        $results = new Results(
            Result::failed(ForkKey::of('a'), $first),
            Result::succeeded(ForkKey::of('b'), 2),
            Result::failed(ForkKey::of('c'), $second),
        );

        try {
            $results->unwrap();
            self::fail('Expected JoinException.');
        } catch (\SergeyAPavlov\PhpForkJoin\Exceptions\JoinException $exception) {
            self::assertSame(['a' => $first, 'c' => $second], $exception->failures);
            self::assertSame($first, $exception->getPrevious());
            self::assertStringContainsString('2 task(s)', $exception->getMessage());
            self::assertStringContainsString('"a" (boom)', $exception->getMessage());
            self::assertStringContainsString('"c" (bang)', $exception->getMessage());
        }
    }
}
