<?php

declare(strict_types=1);

namespace SergeyAPavlov\PhpForkJoin\Tests;

use SergeyAPavlov\PhpForkJoin\Exceptions\ResultNotReady;
use SergeyAPavlov\PhpForkJoin\Exceptions\TaskFailed;
use SergeyAPavlov\PhpForkJoin\Fork;
use SergeyAPavlov\PhpForkJoin\ForkJoin;
use SergeyAPavlov\PhpForkJoin\Repository\InMemoryResultRepository;
use SergeyAPavlov\PhpForkJoin\Result\ForkKey;
use SergeyAPavlov\PhpForkJoin\Result\Result;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ForkTest extends TestCase
{
    private InMemoryResultRepository $repository;

    private ForkJoin $forkJoin;

    protected function setUp(): void
    {
        $this->repository = new InMemoryResultRepository();
        $this->forkJoin = new ForkJoin($this->repository);
    }

    public function testKeyReturnsForkKey(): void
    {
        $fork = $this->forkJoin->fork(fn (): int => 1, 'a');

        self::assertInstanceOf(Fork::class, $fork);
        self::assertSame('a', $fork->key()->path());
        self::assertTrue(ForkKey::of('a')->equals($fork->key()));
    }

    public function testResultReturnsStoredResult(): void
    {
        $fork = $this->forkJoin->fork(fn (): array => ['ok' => true], 'a');

        $result = $fork->result();

        self::assertSame($this->repository->find(ForkKey::of('a')), $result);
        self::assertSame(['ok' => true], $result->value);
    }

    public function testResultThrowsWhenKeyMissing(): void
    {
        $fork = $this->forkJoin->fork(fn (): string => 'x', 'a');
        $this->repository->clear();

        $this->expectException(ResultNotReady::class);
        $fork->result();
    }

    public function testJoinThrowsTaskFailedForFailedFork(): void
    {
        $fork = $this->forkJoin->fork(fn () => throw new RuntimeException('boom'), 'bad');

        $this->expectException(TaskFailed::class);
        $fork->join();
    }

    public function testJoinReturnsResultValue(): void
    {
        $fork = $this->forkJoin->fork(fn (): ?string => null, 'null-value');

        self::assertNull($fork->join());
        self::assertInstanceOf(Result::class, $fork->result());
    }
}
