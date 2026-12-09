<?php

declare(strict_types=1);

namespace SergeyAPavlov\PhpForkJoin\Tests\Result;

use SergeyAPavlov\PhpForkJoin\Result\ForkKey;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ForkKeyTest extends TestCase
{
    public function testRootUsesDefaultId(): void
    {
        $key = ForkKey::root();

        self::assertSame('root', $key->id);
        self::assertNull($key->parent);
        self::assertSame('root', $key->path());
    }

    public function testRootAcceptsCustomId(): void
    {
        $key = ForkKey::root('app');

        self::assertSame('app', $key->id);
        self::assertNull($key->parent);
        self::assertSame('app', $key->path());
    }

    public function testOfCreatesKeyWithoutParent(): void
    {
        $key = ForkKey::of('a');

        self::assertSame('a', $key->id);
        self::assertNull($key->parent);
        self::assertSame('a', $key->path());
    }

    public function testChildLinksParentAndBuildsPath(): void
    {
        $root = ForkKey::root();
        $user = $root->child('fetch-user');
        $avatar = $user->child('avatar');

        self::assertSame('root/fetch-user/avatar', $avatar->path());
        self::assertSame($user, $avatar->parent);
        self::assertSame($root, $user->parent);
        self::assertSame('root/fetch-user', $user->path());
    }

    public function testChildDoesNotMutateParent(): void
    {
        $root = ForkKey::root();
        $root->child('first');
        $root->child('second');

        self::assertSame('root', $root->path());
    }

    public function testStringCastReturnsPath(): void
    {
        $key = ForkKey::root()->child('a')->child('b');

        self::assertSame('root/a/b', (string) $key);
        self::assertSame($key->path(), (string) $key);
    }

    public function testEqualsForSameChainBuiltSeparately(): void
    {
        $left = ForkKey::root()->child('fetch-user')->child('avatar');
        $right = ForkKey::root()->child('fetch-user')->child('avatar');

        self::assertNotSame($left, $right);
        self::assertTrue($left->equals($right));
        self::assertTrue($right->equals($left));
    }

    public function testEqualsForSameInstance(): void
    {
        $key = ForkKey::of('a');

        self::assertTrue($key->equals($key));
    }

    public function testEqualsIsFalseForDifferentId(): void
    {
        self::assertFalse(ForkKey::of('a')->equals(ForkKey::of('b')));
    }

    public function testEqualsIsFalseForDifferentDepth(): void
    {
        self::assertFalse(ForkKey::of('a')->equals(ForkKey::of('a')->child('b')));
        self::assertFalse(ForkKey::of('a')->child('b')->equals(ForkKey::of('a')));
    }

    public function testEqualsIsFalseForDifferentParent(): void
    {
        $left = ForkKey::of('root-a')->child('task');
        $right = ForkKey::of('root-b')->child('task');

        self::assertSame('task', $left->id);
        self::assertSame('task', $right->id);
        self::assertFalse($left->equals($right));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidIdProvider(): iterable
    {
        yield 'empty string' => [''];
        yield 'only whitespace' => ['   '];
        yield 'with slash' => ['fetch/user'];
        yield 'with leading slash' => ['/root'];
        yield 'with trailing slash' => ['root/'];
        yield 'with inner space' => ['fetch user'];
        yield 'with newline' => ["fetch\nuser"];
        yield 'with tab' => ["fetch\tuser"];
    }

    #[DataProvider('invalidIdProvider')]
    public function testRejectsInvalidId(string $id): void
    {
        $this->expectException(InvalidArgumentException::class);

        ForkKey::of($id);
    }

    public function testRejectsInvalidChildId(): void
    {
        $this->expectException(InvalidArgumentException::class);

        ForkKey::root()->child('a/b');
    }
}
