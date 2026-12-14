<?php

declare(strict_types=1);

namespace SergeyAPavlov\PhpForkJoin\Result;

use SergeyAPavlov\PhpForkJoin\Exceptions\ResultNotReady;
use SergeyAPavlov\PhpForkJoin\Exceptions\TaskFailed;
use DateTimeImmutable;
use LogicException;
use Throwable;

/**
 * Immutable snapshot of a fork result.
 *
 * Created only by factories: pending() — placeholder while the work runs,
 * succeeded() / failed() — final states with the settlement time.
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
     * Placeholder while the work is running: ForkJoin::fork() stores it
     * right before executing the work.
     */
    public static function pending(ForkKey $key): self
    {
        return new self($key, State::Pending);
    }

    /**
     * The work succeeded; $value is its result.
     */
    public static function succeeded(ForkKey $key, mixed $value, ?float $duration = null): self
    {
        return new self($key, State::Succeeded, $value, null, $duration, new DateTimeImmutable());
    }

    /**
     * The work failed; $error is the original task exception.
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
     * Returns the value of a successful result.
     *
     * @throws ResultNotReady when the result is still pending
     * @throws TaskFailed     when the task failed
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
            $this->key->path(),
        ));
    }
}
