<?php

declare(strict_types=1);

namespace SergeyAPavlov\PhpForkJoin\Repository;

use SergeyAPavlov\PhpForkJoin\Result\ForkKey;
use SergeyAPavlov\PhpForkJoin\Result\Result;
use Countable;

/**
 * In-memory repository: a "key path => result" array.
 *
 * The path is unique (ForkKey rejects "/" and whitespace in ids), so it is also
 * used as the storage key: root("x")->child("y") and an independently created
 * identical key resolve to the same slot.
 */
final class InMemoryResultRepository implements ResultRepository, Countable
{
    /** @var array<string, Result> */
    private array $results = [];

    public function save(Result $result): void
    {
        $this->results[$result->key->path()] = $result;
    }

    public function find(ForkKey $key): ?Result
    {
        return $this->results[$key->path()] ?? null;
    }

    public function has(ForkKey $key): bool
    {
        return isset($this->results[$key->path()]);
    }

    public function forget(ForkKey $key): ?Result
    {
        $path = $key->path();
        $result = $this->results[$path] ?? null;

        unset($this->results[$path]);

        return $result;
    }

    /**
     * @return list<Result>
     */
    public function all(): array
    {
        return array_values($this->results);
    }

    /**
     * @return list<Result>
     */
    public function childrenOf(ForkKey $parent): array
    {
        $children = [];

        foreach ($this->results as $result) {
            if ($result->key->parent !== null && $result->key->parent->equals($parent)) {
                $children[] = $result;
            }
        }

        return $children;
    }

    public function count(): int
    {
        return count($this->results);
    }

    public function clear(): void
    {
        $this->results = [];
    }
}
