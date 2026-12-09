<?php

declare(strict_types=1);

namespace Acme\Fj\Result;

use InvalidArgumentException;

/**
 * Идентификатор форка: локальное имя внутри родителя плюс ссылка на родителя.
 *
 * Путь собирается из цепочки родителей: root()->child('fetch-user')->child('avatar')
 * даёт "root/fetch-user/avatar". Ключ иммутабелен: любой child() создаёт новый экземпляр,
 * исходный остаётся неизменным.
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
                $id
            ));
        }

        $this->id = $id;
        $this->parent = $parent;
    }

    /**
     * Корневой ключ. Без аргумента получает id "root".
     */
    public static function root(?string $id = null): self
    {
        return new self($id ?? self::DEFAULT_ROOT_ID, null);
    }

    /**
     * Самостоятельный ключ без родителя — для форков, запущенных вне дерева.
     */
    public static function of(string $id): self
    {
        return new self($id, null);
    }

    /**
     * Дочерний ключ: текущий ключ становится родителем.
     */
    public function child(string $id): self
    {
        return new self($id, $this);
    }

    /**
     * Полный путь от корня до текущего ключа: "root/fetch-user/avatar".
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
     * Структурное сравнение: совпадают id и вся цепочка родителей.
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
