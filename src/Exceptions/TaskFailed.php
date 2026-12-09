<?php

declare(strict_types=1);

namespace Acme\Fj\Exceptions;

use Acme\Fj\Result\ForkKey;
use RuntimeException;
use Throwable;

/**
 * Форк завершился ошибкой: оборачивает исходное исключение задачи.
 */
final class TaskFailed extends RuntimeException implements ForkJoinException
{
    public readonly ForkKey $key;

    public function __construct(ForkKey $key, Throwable $error)
    {
        parent::__construct(
            sprintf('Fork "%s" failed: %s', $key->path(), $error->getMessage()),
            0,
            $error
        );

        $this->key = $key;
    }
}
