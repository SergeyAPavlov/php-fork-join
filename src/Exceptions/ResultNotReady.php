<?php

declare(strict_types=1);

namespace SergeyAPavlov\PhpForkJoin\Exceptions;

use SergeyAPavlov\PhpForkJoin\Result\ForkKey;
use LogicException;

/**
 * The result is not settled yet: the fork is in the pending state.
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
