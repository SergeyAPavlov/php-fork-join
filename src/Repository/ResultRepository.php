<?php

declare(strict_types=1);

namespace SergeyAPavlov\PhpForkJoin\Repository;

use SergeyAPavlov\PhpForkJoin\Result\ForkKey;
use SergeyAPavlov\PhpForkJoin\Result\Result;

/**
 * Fork result storage: the single point for reading and writing state.
 */
interface ResultRepository
{
    /**
     * Saves the result; saving the same key again overwrites the previous one.
     */
    public function save(Result $result): void;

    /**
     * Finds a result by key or returns null.
     */
    public function find(ForkKey $key): ?Result;

    public function has(ForkKey $key): bool;

    /**
     * Removes the result and returns it, or null when the key did not exist.
     */
    public function forget(ForkKey $key): ?Result;

    /**
     * All stored results in insertion order.
     *
     * @return list<Result>
     */
    public function all(): array;

    /**
     * Direct children of the given key (no grandchildren).
     *
     * @return list<Result>
     */
    public function childrenOf(ForkKey $parent): array;

    public function count(): int;

    public function clear(): void;
}
