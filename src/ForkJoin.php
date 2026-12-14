<?php

declare(strict_types=1);

namespace SergeyAPavlov\PhpForkJoin;

use SergeyAPavlov\PhpForkJoin\Exceptions\TaskFailed;
use SergeyAPavlov\PhpForkJoin\Repository\ResultRepository;
use SergeyAPavlov\PhpForkJoin\Result\ForkKey;
use SergeyAPavlov\PhpForkJoin\Result\Result;
use SergeyAPavlov\PhpForkJoin\Result\Results;
use Throwable;

/**
 * Fork-join facade: runs the work and stores the result in the repository.
 *
 * There is no asynchrony: fork() executes $work immediately and returns a ready handle.
 * A work error never escapes fork(): it is stored as a failed result and surfaces
 * at join() as TaskFailed.
 */
final class ForkJoin
{
    private int $sequence = 0;

    public function __construct(private readonly ResultRepository $repository)
    {
    }

    /**
     * Runs the work and returns a handle to its result.
     *
     * Fork key: $parent->child($key), ForkKey::of($key) without a parent,
     * or a generated "fork-N" when $key is omitted.
     * The same key overwrites the previous result (upsert).
     */
    public function fork(callable $work, ?string $key = null, ?ForkKey $parent = null): Fork
    {
        $forkKey = $this->forkKey($key, $parent);

        $this->repository->save(Result::pending($forkKey));

        $startedAt = hrtime(true);

        try {
            $value = $work();
            $this->repository->save(Result::succeeded($forkKey, $value, $this->elapsed($startedAt)));
        } catch (Throwable $error) {
            $this->repository->save(Result::failed($forkKey, $error, $this->elapsed($startedAt)));
        }

        return new Fork($forkKey, $this->repository);
    }

    /**
     * fork + join: returns the work result or throws TaskFailed.
     *
     * @throws TaskFailed
     */
    public function invoke(callable $work, ?string $key = null): mixed
    {
        return $this->fork($work, $key)->join();
    }

    /**
     * Runs a set of tasks in order and collects the results of the step.
     *
     * A single task failure does not stop the run: it lands in Results::failures().
     *
     * @param array<array-key, callable> $tasks task id => work
     */
    public function all(array $tasks): Results
    {
        $results = [];

        foreach ($tasks as $key => $work) {
            $results[] = $this->fork($work, (string) $key)->result();
        }

        return new Results(...$results);
    }

    public function repository(): ResultRepository
    {
        return $this->repository;
    }

    private function forkKey(?string $key, ?ForkKey $parent): ForkKey
    {
        if ($key !== null) {
            return $parent !== null ? $parent->child($key) : ForkKey::of($key);
        }

        do {
            $generated = 'fork-' . ++$this->sequence;
            $candidate = $parent !== null ? $parent->child($generated) : ForkKey::of($generated);
        } while ($this->repository->has($candidate));

        return $candidate;
    }

    /**
     * Work duration in seconds.
     */
    private function elapsed(int $startedAt): float
    {
        return (hrtime(true) - $startedAt) / 1_000_000_000;
    }
}
