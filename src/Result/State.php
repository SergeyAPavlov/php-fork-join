<?php

declare(strict_types=1);

namespace Acme\Fj\Result;

/**
 * Состояние форка: ровно три значения, переход только pending → succeeded/failed.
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
