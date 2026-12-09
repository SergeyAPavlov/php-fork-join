<?php

declare(strict_types=1);

namespace SergeyAPavlov\PhpForkJoin\Result;

/**
 * Fork state: exactly three values; transitions go only pending → succeeded/failed.
 */
enum State: string
{
    case Pending = 'pending';
    case Succeeded = 'succeeded';
    case Failed = 'failed';

    public function isSettled(): bool
    {
        return $this !== self::Pending;
    }
}
