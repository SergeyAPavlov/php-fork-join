<?php

declare(strict_types=1);

namespace Acme\Fj\Result;

use Acme\Fj\Exceptions\ResultNotReady;
use Acme\Fj\Exceptions\TaskFailed;
use DateTimeImmutable;
use LogicException;
use Throwable;

/**
 * Иммутабельный снимок результата форка.
 *
 * Создаётся только фабриками: pending() — форк ещё не выполнялся,
 * succeeded() / failed() — финальные состояния с временем фиксации.
 */
final class Result
{
    public readonly ForkKey $key;

    public readonly State $state;

    public readonly mixed $value;

    public readonly ?Throwable $error;

    public readonly ?float $duration;

    public readonly ?DateTimeImmutable $settledAt;

    private function __construct(
        ForkKey $key,
        State $state,
        mixed $value = null,
        ?Throwable $error = null,
        ?float $duration = null,
        ?DateTimeImmutable $settledAt = null,
    ) {
        $this->key = $key;
        $this->state = $state;
        $this->value = $value;
        $this->error = $error;
        $this->duration = $duration;
        $this->settledAt = $settledAt;
    }

    /**
     * Форк создан, но работа ещё не выполнялась.
     */
    public static function pending(ForkKey $key): self
    {
        return new self($key, State::Pending);
    }

    /**
     * Работа выполнена успешно; $value — её результат.
     */
    public static function succeeded(ForkKey $key, mixed $value, ?float $duration = null): self
    {
        return new self($key, State::Succeeded, $value, null, $duration, new DateTimeImmutable());
    }

    /**
     * Работа упала; $error — исходное исключение задачи.
     */
    public static function failed(ForkKey $key, Throwable $error, ?float $duration = null): self
    {
        return new self($key, State::Failed, null, $error, $duration, new DateTimeImmutable());
    }

    public function isSettled(): bool
    {
        return $this->state->isSettled();
    }

    public function isSuccess(): bool
    {
        return $this->state === State::Succeeded;
    }

    /**
     * Возвращает значение успешного результата.
     *
     * @throws ResultNotReady если результат ещё pending
     * @throws TaskFailed     если задача завершилась ошибкой
     */
    public function unwrap(): mixed
    {
        if ($this->state === State::Succeeded) {
            return $this->value;
        }

        if ($this->state === State::Failed) {
            throw new TaskFailed($this->key, $this->failure());
        }

        throw new ResultNotReady($this->key);
    }

    private function failure(): Throwable
    {
        return $this->error ?? throw new LogicException(sprintf(
            'Failed result for fork "%s" has no error.',
            $this->key->path()
        ));
    }
}
