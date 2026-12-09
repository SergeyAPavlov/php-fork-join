<?php

declare(strict_types=1);

namespace Acme\Fj\Repository;

use Acme\Fj\Result\ForkKey;
use Acme\Fj\Result\Result;

/**
 * Хранилище результатов форков: единственная точка чтения/записи состояния.
 */
interface ResultRepository
{
    /**
     * Сохраняет результат; повторное сохранение того же ключа перезаписывает предыдущий.
     */
    public function save(Result $result): void;

    /**
     * Находит результат по ключу или возвращает null.
     */
    public function find(ForkKey $key): ?Result;

    public function has(ForkKey $key): bool;

    /**
     * Удаляет результат и возвращает его, либо null, если ключа не было.
     */
    public function forget(ForkKey $key): ?Result;

    /**
     * Все сохранённые результаты в порядке сохранения.
     *
     * @return list<Result>
     */
    public function all(): array;

    /**
     * Прямые потомки указанного ключа (без внуков).
     *
     * @return list<Result>
     */
    public function childrenOf(ForkKey $parent): array;

    public function count(): int;

    public function clear(): void;
}
