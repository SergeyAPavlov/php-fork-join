<?php

declare(strict_types=1);

namespace SergeyAPavlov\PhpForkJoin;

use SergeyAPavlov\PhpForkJoin\Exceptions\ResultNotReady;
use SergeyAPavlov\PhpForkJoin\Exceptions\TaskFailed;
use SergeyAPavlov\PhpForkJoin\Repository\ResultRepository;
use SergeyAPavlov\PhpForkJoin\Result\ForkKey;
use SergeyAPavlov\PhpForkJoin\Result\Result;

/**
 * Handle to an already executed fork.
 *
 * It does not keep the result itself: it reads it from the repository, so it always
 * sees the current state (including a result overwritten by another fork with the same key).
 */
final class Fork
{
    public function __construct(
        private readonly ForkKey $key,
        private readonly ResultRepository $repository,
    ) {
    }

    public function key(): ForkKey
    {
        return $this->key;
    }

    /**
     * @throws ResultNotReady when the repository has no result for the key
     */
    public function result(): Result
    {
        return $this->repository->find($this->key) ?? throw new ResultNotReady($this->key);
    }

    /**
     * Value of a successful fork.
     *
     * @throws ResultNotReady when the result does not exist yet
     * @throws TaskFailed when the work failed
     */
    public function join(): mixed
    {
        return $this->result()->unwrap();
    }
}
