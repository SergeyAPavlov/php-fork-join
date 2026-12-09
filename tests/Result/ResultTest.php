<?php

declare(strict_types=1);

namespace SergeyAPavlov\PhpForkJoin\Tests\Result;

use SergeyAPavlov\PhpForkJoin\Exceptions\ForkJoinException;
use SergeyAPavlov\PhpForkJoin\Exceptions\ResultNotReady;
use SergeyAPavlov\PhpForkJoin\Exceptions\TaskFailed;
use SergeyAPavlov\PhpForkJoin\Result\ForkKey;
use SergeyAPavlov\PhpForkJoin\Result\Result;
use SergeyAPavlov\PhpForkJoin\Result\State;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use RuntimeException;

final class ResultTest extends TestCase
{
    public function testPendingIsNotSettled(): void
    {
        $key = ForkKey::of('a');
        $result = Result::pending($key);

        self::assertSame($key, $result->key);
        self::assertSame(State::Pending, $result->state);
        self::assertNull($result->value);
        self::assertNull($result->error);
        self::assertNull($result->duration);
        self::assertNull($result->settledAt);
        self::assertFalse($result->isSettled());
        self::assertFalse($result->isSuccess());
    }

    public function testPendingUnwrapThrowsResultNotReady(): void
    {
        $result = Result::pending(ForkKey::root()->child('task'));

        $this->expectException(ResultNotReady::class);
        $this->expectExceptionMessage('root/task');

        $result->unwrap();
    }

    public function testPendingUnwrapExceptionCarriesKey(): void
    {
        $key = ForkKey::of('a');

        try {
            Result::pending($key)->unwrap();
            self::fail('ResultNotReady expected.');
        } catch (ResultNotReady $e) {
            self::assertSame($key, $e->key);
        }
    }

    public function testSucceeded(): void
    {
        $key = ForkKey::of('a');
        $createdAt = new DateTimeImmutable();

        $result = Result::succeeded($key, ['ok' => true], 0.25);

        self::assertSame($key, $result->key);
        self::assertSame(State::Succeeded, $result->state);
        self::assertSame(['ok' => true], $result->value);
        self::assertNull($result->error);
        self::assertSame(0.25, $result->duration);
        self::assertInstanceOf(DateTimeImmutable::class, $result->settledAt);
        self::assertGreaterThanOrEqual($createdAt, $result->settledAt);
        self::assertTrue($result->isSettled());
        self::assertTrue($result->isSuccess());
        self::assertSame(['ok' => true], $result->unwrap());
    }

    public function testSucceededAllowsNullValueAndMissingDuration(): void
    {
        $result = Result::succeeded(ForkKey::of('a'), null);

        self::assertNull($result->value);
        self::assertNull($result->duration);
        self::assertTrue($result->isSuccess());
        self::assertNull($result->unwrap());
    }

    public function testFailed(): void
    {
        $key = ForkKey::of('a');
        $error = new RuntimeException('Boom');

        $result = Result::failed($key, $error, 1.5);

        self::assertSame($key, $result->key);
        self::assertSame(State::Failed, $result->state);
        self::assertNull($result->value);
        self::assertSame($error, $result->error);
        self::assertSame(1.5, $result->duration);
        self::assertInstanceOf(DateTimeImmutable::class, $result->settledAt);
        self::assertTrue($result->isSettled());
        self::assertFalse($result->isSuccess());
    }

    public function testFailedUnwrapThrowsTaskFailed(): void
    {
        $key = ForkKey::root()->child('boom');
        $error = new RuntimeException('Boom');

        try {
            Result::failed($key, $error)->unwrap();
            self::fail('TaskFailed expected.');
        } catch (TaskFailed $e) {
            self::assertSame($key, $e->key);
            self::assertSame($error, $e->getPrevious());
            self::assertInstanceOf(ForkJoinException::class, $e);
            self::assertStringContainsString('root/boom', $e->getMessage());
            self::assertStringContainsString('Boom', $e->getMessage());
        }
    }

    public function testPropertiesAreReadonly(): void
    {
        $properties = ['key', 'state', 'value', 'error', 'duration', 'settledAt'];

        foreach ($properties as $name) {
            $property = new ReflectionProperty(Result::class, $name);

            self::assertTrue($property->isReadOnly(), sprintf('Result::$%s must be readonly.', $name));
        }
    }
}
