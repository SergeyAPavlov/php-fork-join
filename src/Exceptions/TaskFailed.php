<?php

declare(strict_types=1);

namespace SergeyAPavlov\PhpForkJoin\Exceptions;

use SergeyAPavlov\PhpForkJoin\Result\ForkKey;
use RuntimeException;
use Throwable;

/**
 * The fork failed: wraps the original exception thrown by the task.
 */
final class TaskFailed extends RuntimeException implements ForkJoinException
{
    public readonly ForkKey $key;

    public function __construct(ForkKey $key, Throwable $error)
    {
        parent::__construct(
            sprintf('Fork "%s" failed: %s', $key->path(), $error->getMessage()),
            0,
            $error,
        );

        $this->key = $key;
    }
}
