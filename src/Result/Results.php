<?php

declare(strict_types=1);

namespace SergeyAPavlov\PhpForkJoin\Result;

use SergeyAPavlov\PhpForkJoin\Exceptions\JoinException;
use ArrayIterator;
use Countable;
use IteratorAggregate;
use OutOfBoundsException;
use Throwable;
use Traversable;

/**
 * Collection of results of a single step (what ForkJoin::all() returns).
 *
 * The key inside is a fork path (ForkKey::path()); for forks without a parent it equals
 * the task id, so Results::values() from the example yields "seg-0" => value.
 * Iterates as path => Result in insertion order.
 *
 * @implements IteratorAggregate<string, Result>
 */
final class Results implements Countable, IteratorAggregate
{
    /** @var array<string, Result> */
    private array $results = [];

    public function __construct(Result ...$results)
    {
        foreach ($results as $result) {
            $this->results[$result->key->path()] = $result;
        }
    }

    /**
     * @param ForkKey|string $key fork key or path string ("root/user")
     *
     * @throws OutOfBoundsException when there is no result for such a key
     */
    public function get(ForkKey|string $key): Result
    {
        $path = $this->pathOf($key);

        return $this->results[$path] ?? throw new OutOfBoundsException(
            sprintf('No result for fork "%s".', $path),
        );
    }

    public function has(ForkKey|string $key): bool
    {
        return isset($this->results[$this->pathOf($key)]);
    }

    /**
     * Successful results only: path => value.
     *
     * @return array<string, mixed>
     */
    public function values(): array
    {
        $values = [];

        foreach ($this->results as $path => $result) {
            if ($result->isSuccess()) {
                $values[$path] = $result->value;
            }
        }

        return $values;
    }

    /**
     * Failed results only: path => original error.
     *
     * @return array<string, Throwable>
     */
    public function failures(): array
    {
        $failures = [];

        foreach ($this->results as $path => $result) {
            if ($result->state === State::Failed && $result->error !== null) {
                $failures[$path] = $result->error;
            }
        }

        return $failures;
    }

    public function hasFailures(): bool
    {
        return $this->failures() !== [];
    }

    /**
     * Values of all successful tasks, or JoinException with all errors.
     *
     * @return array<string, mixed>
     *
     * @throws JoinException when at least one task failed
     */
    public function unwrap(): array
    {
        $failures = $this->failures();

        if ($failures !== []) {
            throw new JoinException($failures);
        }

        return $this->values();
    }

    public function count(): int
    {
        return count($this->results);
    }

    /**
     * @return Traversable<string, Result>
     */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->results);
    }

    private function pathOf(ForkKey|string $key): string
    {
        return $key instanceof ForkKey ? $key->path() : $key;
    }
}
