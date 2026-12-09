<?php

declare(strict_types=1);

namespace Acme\Fj\Repository;

use Acme\Fj\Result\ForkKey;
use Acme\Fj\Result\Result;
use Countable;

/**
 * Репозиторий в памяти: массив "путь ключа => результат".
 *
 * Путь уникален (ForkKey не допускает "/" и пробелы в id), поэтому он же
 * служит ключом хранения: root("x")->child("y") и отдельно созданный такой же
 * ключ попадают в один слот.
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
