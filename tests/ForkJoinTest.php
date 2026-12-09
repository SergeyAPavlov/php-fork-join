<?php

declare(strict_types=1);

namespace SergeyAPavlov\PhpForkJoin\Tests;

use SergeyAPavlov\PhpForkJoin\Exceptions\JoinException;
use SergeyAPavlov\PhpForkJoin\ForkJoin;
use SergeyAPavlov\PhpForkJoin\Repository\InMemoryResultRepository;
use SergeyAPavlov\PhpForkJoin\Result\ForkKey;
use SergeyAPavlov\PhpForkJoin\Result\Result;
use SergeyAPavlov\PhpForkJoin\Result\Results;
use SergeyAPavlov\PhpForkJoin\Result\State;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ForkJoinTest extends TestCase
{
    private InMemoryResultRepository $repository;

    private ForkJoin $forkJoin;

    protected function setUp(): void
    {
        $this->repository = new InMemoryResultRepository();
        $this->forkJoin = new ForkJoin($this->repository);
    }

    public function testForkExecutesWorkAndStoresSucceededResult(): void
    {
        $fork = $this->forkJoin->fork(fn (): int => 20 + 22, 'sum');

        $result = $fork->result();

        self::assertSame(42, $result->unwrap());
        self::assertSame(State::Succeeded, $result->state);
        self::assertTrue($result->isSuccess());
        self::assertTrue($result->isSettled());
        self::assertNotNull($result->settledAt);
        self::assertSame($result, $this->repository->find(ForkKey::of('sum')));
    }

    public function testForkKeyAndResultAccessibleThroughFork(): void
    {
        $fork = $this->forkJoin->fork(fn (): string => 'done', 'a');

        self::assertSame('a', $fork->key()->path());
        self::assertSame('a', $fork->key()->id);
        self::assertSame('done', $fork->join());
    }

    public function testPendingIsStoredBeforeWorkRuns(): void
    {
        $seen = null;

        $this->forkJoin->fork(function () use (&$seen): string {
            $seen = $this->repository->find(ForkKey::of('probe'));

            return 'done';
        }, 'probe');

        self::assertInstanceOf(Result::class, $seen);
        self::assertSame(State::Pending, $seen->state);
        self::assertFalse($seen->isSettled());
    }

    public function testForkDoesNotThrowOnFailure(): void
    {
        $fork = $this->forkJoin->fork(function (): void {
            throw new RuntimeException('boom');
        }, 'bad');

        $result = $fork->result();

        self::assertSame(State::Failed, $result->state);
        self::assertFalse($result->isSuccess());
        self::assertTrue($result->isSettled());
        self::assertSame('boom', $result->error?->getMessage());
    }

    public function testForkWithParentCreatesChildKey(): void
    {
        $root = ForkKey::root();

        $user = $this->forkJoin->fork(fn (): array => ['id' => 1], 'user', $root);
        $avatar = $this->forkJoin->fork(fn (): string => 'avatar.png', 'avatar', $user->key());

        self::assertSame('root/user', $user->key()->path());
        self::assertSame('root/user/avatar', $avatar->key()->path());
        self::assertSame($root, $user->key()->parent);
        self::assertSame($user->key(), $avatar->key()->parent);
    }

    public function testChildrenOfReturnsDirectChildren(): void
    {
        $root = ForkKey::root();

        $user = $this->forkJoin->fork(fn (): array => ['id' => 1], 'user', $root);
        $avatar = $this->forkJoin->fork(fn (): string => 'avatar.png', 'avatar', $user->key());

        self::assertSame([$user->result()], $this->repository->childrenOf($root));
        self::assertSame([$avatar->result()], $this->repository->childrenOf($user->key()));
    }

    public function testGeneratedKeysAreUnique(): void
    {
        $first = $this->forkJoin->fork(fn (): int => 1);
        $second = $this->forkJoin->fork(fn (): int => 2);

        self::assertSame('fork-1', $first->key()->path());
        self::assertSame('fork-2', $second->key()->path());
    }

    public function testGeneratedKeysAvoidExistingOnes(): void
    {
        $this->forkJoin->fork(fn (): int => 0, 'fork-1');

        $generated = $this->forkJoin->fork(fn (): int => 1);

        self::assertSame('fork-2', $generated->key()->path());
    }

    public function testGeneratedKeysRespectParent(): void
    {
        $parent = ForkKey::root('app');

        $fork = $this->forkJoin->fork(fn (): string => 'x', null, $parent);

        self::assertSame('app/fork-1', $fork->key()->path());
    }

    public function testInvokeReturnsValue(): void
    {
        self::assertSame(42, $this->forkJoin->invoke(fn (): int => 42, 'answer'));
        self::assertSame(State::Succeeded, $this->repository->find(ForkKey::of('answer'))?->state);
    }

    public function testInvokeRethrowsTaskFailed(): void
    {
        try {
            $this->forkJoin->invoke(fn () => throw new RuntimeException('nope'), 'invoke-bad');
            self::fail('Expected TaskFailed.');
        } catch (\SergeyAPavlov\PhpForkJoin\Exceptions\TaskFailed $error) {
            self::assertSame('invoke-bad', $error->key->path());
            self::assertSame('nope', $error->getPrevious()?->getMessage());
        }
    }

    public function testDurationIsMeasured(): void
    {
        $fork = $this->forkJoin->fork(function (): string {
            usleep(2_000);

            return 'slow';
        }, 'slow');

        $duration = $fork->result()->duration;

        self::assertNotNull($duration);
        self::assertGreaterThan(0.0, $duration);
    }

    public function testAllRunsTasksInOrderAndCollectsValues(): void
    {
        $results = $this->forkJoin->all([
            'a' => fn (): int => 20,
            'b' => fn (): int => 22,
        ]);

        self::assertInstanceOf(Results::class, $results);
        self::assertCount(2, $results);
        self::assertSame(['a', 'b'], array_keys($results->values()));
        self::assertSame(['a' => 20, 'b' => 22], $results->values());
        self::assertFalse($results->hasFailures());
        self::assertSame(['a' => 20, 'b' => 22], $results->unwrap());
        self::assertSame(20, $results->get('a')->unwrap());
        self::assertSame(22, $results->get(ForkKey::of('b'))->unwrap());
    }

    public function testAllContinuesAfterFailure(): void
    {
        $results = $this->forkJoin->all([
            'ok-1' => fn (): string => 'one',
            'bad' => fn () => throw new RuntimeException('segment failed'),
            'ok-2' => fn (): string => 'two',
        ]);

        self::assertCount(3, $results);
        self::assertTrue($results->hasFailures());
        self::assertSame(['ok-1' => 'one', 'ok-2' => 'two'], $results->values());
        self::assertSame('segment failed', $results->failures()['bad']->getMessage());
        self::assertSame(State::Failed, $results->get('bad')->state);
        self::assertCount(3, $this->repository);
    }

    public function testAllUnwrapAggregatesFailures(): void
    {
        $results = $this->forkJoin->all([
            'bad-1' => fn () => throw new RuntimeException('boom'),
            'ok' => fn (): string => 'fine',
            'bad-2' => fn () => throw new RuntimeException('bang'),
        ]);

        try {
            $results->unwrap();
            self::fail('Expected JoinException.');
        } catch (JoinException $exception) {
            self::assertSame(['bad-1', 'bad-2'], array_keys($exception->failures));
            self::assertStringContainsString('2 task(s)', $exception->getMessage());
        }
    }

    public function testAllWithEmptyTasksReturnsEmptyResults(): void
    {
        $results = $this->forkJoin->all([]);

        self::assertCount(0, $results);
        self::assertSame([], $results->values());
        self::assertFalse($results->hasFailures());
        self::assertSame([], $results->unwrap());
    }

    public function testRepositoryReturnsSameInstance(): void
    {
        self::assertSame($this->repository, $this->forkJoin->repository());
    }
}
