<?php

declare(strict_types=1);

namespace Acme\Fj;

use Acme\Fj\Repository\ResultRepository;
use Acme\Fj\Result\ForkKey;
use Acme\Fj\Result\Result;
use Acme\Fj\Result\Results;
use Throwable;

/**
 * Фасад fork-join: запускает работу и фиксирует результат в репозитории.
 *
 * Асинхронности нет: fork() сразу выполняет $work и возвращает готовую ручку.
 * Ошибка работы не вылетает из fork() — она сохраняется как failed-результат
 * и всплывает при join() в виде TaskFailed.
 */
final class ForkJoin
{
    private int $sequence = 0;

    public function __construct(private readonly ResultRepository $repository)
    {
    }

    /**
     * Выполняет работу и возвращает ручку на её результат.
     *
     * Ключ форка: $parent->child($key), ForkKey::of($key) без родителя,
     * либо сгенерированный "fork-N", если $key не задан.
     * Одинаковый ключ перезаписывает предыдущий результат (upsert).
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
     * fork + join: возвращает значение работы либо бросает TaskFailed.
     *
     * @throws \Acme\Fj\Exceptions\TaskFailed
     */
    public function invoke(callable $work, ?string $key = null): mixed
    {
        return $this->fork($work, $key)->join();
    }

    /**
     * Выполняет набор задач по порядку и собирает результаты шага.
     *
     * Ошибка отдельной задачи не прерывает проход: она попадает в Results::failures().
     *
     * @param array<array-key, callable> $tasks id задачи => работа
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
     * Длительность работы в секундах.
     */
    private function elapsed(int $startedAt): float
    {
        return (hrtime(true) - $startedAt) / 1_000_000_000;
    }
}
