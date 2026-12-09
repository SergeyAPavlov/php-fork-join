<?php

declare(strict_types=1);

namespace Acme\Fj\Exceptions;

use InvalidArgumentException;
use RuntimeException;
use Throwable;

/**
 * Агрегат ошибок шага: Results::unwrap() бросает его, если упала хотя бы одна задача.
 *
 * Ключи $failures — пути форков, значения — исходные исключения задач.
 */
final class JoinException extends RuntimeException implements ForkJoinException
{
    /** @var array<string, Throwable> */
    public readonly array $failures;

    /**
     * @param array<string, Throwable> $failures путь форка => исходная ошибка
     */
    public function __construct(array $failures)
    {
        if ($failures === []) {
            throw new InvalidArgumentException('JoinException requires at least one failure.');
        }

        $this->failures = $failures;

        parent::__construct($this->buildMessage($failures), 0, reset($failures));
    }

    public function hasFailures(): bool
    {
        return $this->failures !== [];
    }

    /**
     * @param array<string, Throwable> $failures
     */
    private function buildMessage(array $failures): string
    {
        $details = [];

        foreach ($failures as $path => $error) {
            $details[] = sprintf('"%s" (%s)', $path, $error->getMessage());
        }

        return sprintf(
            'Fork join failed for %d task(s): %s',
            count($failures),
            implode('; ', $details)
        );
    }
}
