<?php

declare(strict_types=1);

namespace Acme\Fj\Result;

use Acme\Fj\Exceptions\JoinException;
use ArrayIterator;
use Countable;
use IteratorAggregate;
use OutOfBoundsException;
use Throwable;
use Traversable;

/**
 * Коллекция результатов одного шага (то, что возвращает ForkJoin::all()).
 *
 * Ключ внутри — путь форка (ForkKey::path()); для форков без родителя он совпадает
 * с id задачи, поэтому Results::values() из примера отдаёт "seg-0" => value.
 * Итерируется как путь => Result в порядке добавления.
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
     * @param ForkKey|string $key ключ форка или строка пути ("root/user")
     *
     * @throws OutOfBoundsException если результата с таким ключом нет
     */
    public function get(ForkKey|string $key): Result
    {
        $path = $this->pathOf($key);

        return $this->results[$path] ?? throw new OutOfBoundsException(
            sprintf('No result for fork "%s".', $path)
        );
    }

    public function has(ForkKey|string $key): bool
    {
        return isset($this->results[$this->pathOf($key)]);
    }

    /**
     * Только успешные результаты: путь => значение.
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
     * Только упавшие результаты: путь => исходная ошибка.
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
     * Значения всех успешных задач либо JoinException со всеми ошибками.
     *
     * @return array<string, mixed>
     *
     * @throws JoinException если хотя бы одна задача завершилась ошибкой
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
