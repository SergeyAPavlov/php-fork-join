<?php

declare(strict_types=1);

namespace SergeyAPavlov\PhpForkJoin\Result;

use InvalidArgumentException;

/**
 * Fork identifier: a local name inside the parent plus a reference to the parent.
 *
 * The path is built from the parent chain: root()->child('fetch-user')->child('avatar')
 * yields "root/fetch-user/avatar". Keys are immutable: every child() creates a new instance,
 * the original stays unchanged.
 */
final class ForkKey
{
    public const DEFAULT_ROOT_ID = 'root';

    public readonly string $id;

    public readonly ?self $parent;

    private function __construct(string $id, ?self $parent)
    {
        $id = trim($id);

        if ($id === '') {
            throw new InvalidArgumentException('Fork key id must not be empty.');
        }

        if (preg_match('#[/\s]#', $id) === 1) {
            throw new InvalidArgumentException(sprintf(
                'Fork key id "%s" must not contain "/" or whitespace.',
                $id,
            ));
        }

        $this->id = $id;
        $this->parent = $parent;
    }

    /**
     * Root key. Without an argument it gets the id "root".
     */
    public static function root(?string $id = null): self
    {
        return new self($id ?? self::DEFAULT_ROOT_ID, null);
    }

    /**
     * Standalone key without a parent — for forks started outside a tree.
     */
    public static function of(string $id): self
    {
        return new self($id, null);
    }

    /**
     * Child key: the current key becomes the parent.
     */
    public function child(string $id): self
    {
        return new self($id, $this);
    }

    /**
     * Full path from the root to the current key: "root/fetch-user/avatar".
     */
    public function path(): string
    {
        $segments = [];

        for ($key = $this; $key !== null; $key = $key->parent) {
            $segments[] = $key->id;
        }

        return implode('/', array_reverse($segments));
    }

    /**
     * Structural comparison: ids and the whole parent chain must match.
     */
    public function equals(self $other): bool
    {
        $left = $this;
        $right = $other;

        while ($left !== null && $right !== null) {
            if ($left->id !== $right->id) {
                return false;
            }

            $left = $left->parent;
            $right = $right->parent;
        }

        return $left === null && $right === null;
    }

    public function __toString(): string
    {
        return $this->path();
    }
}
