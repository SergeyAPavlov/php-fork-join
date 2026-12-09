<?php

declare(strict_types=1);

namespace Acme\Fj\Exceptions;

use Acme\Fj\Result\ForkKey;
use LogicException;

/**
 * Результат ещё не зафиксирован: форк в состоянии pending.
 */
final class ResultNotReady extends LogicException implements ForkJoinException
{
    public readonly ForkKey $key;

    public function __construct(ForkKey $key)
    {
        parent::__construct(sprintf('Result for fork "%s" is not ready yet.', $key->path()));

        $this->key = $key;
    }
}
