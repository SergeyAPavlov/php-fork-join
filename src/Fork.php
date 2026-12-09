<?php

declare(strict_types=1);

namespace Acme\Fj;

use Acme\Fj\Exceptions\ResultNotReady;
use Acme\Fj\Repository\ResultRepository;
use Acme\Fj\Result\ForkKey;
use Acme\Fj\Result\Result;

/**
 * Ручка на уже выполненный форк.
 *
 * Не хранит результат сам: читает его из репозитория, поэтому всегда видит
 * актуальное состояние (в том числе перезаписанное другим форком с тем же ключом).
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
     * @throws ResultNotReady если результата по ключу нет в репозитории
     */
    public function result(): Result
    {
        return $this->repository->find($this->key) ?? throw new ResultNotReady($this->key);
    }

    /**
     * Значение успешного форка.
     *
     * @throws ResultNotReady если результата ещё нет
     * @throws \Acme\Fj\Exceptions\TaskFailed если работа завершилась ошибкой
     */
    public function join(): mixed
    {
        return $this->result()->unwrap();
    }
}
