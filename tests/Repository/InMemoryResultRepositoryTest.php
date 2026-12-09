<?php

declare(strict_types=1);

namespace SergeyAPavlov\PhpForkJoin\Tests\Repository;

use SergeyAPavlov\PhpForkJoin\Repository\InMemoryResultRepository;
use SergeyAPavlov\PhpForkJoin\Repository\ResultRepository;
use SergeyAPavlov\PhpForkJoin\Result\ForkKey;
use SergeyAPavlov\PhpForkJoin\Result\Result;
use Countable;
use PHPUnit\Framework\TestCase;

final class InMemoryResultRepositoryTest extends TestCase
{
    private InMemoryResultRepository $repository;

    protected function setUp(): void
    {
        $this->repository = new InMemoryResultRepository();
    }

    public function testImplementsRepositoryAndCountable(): void
    {
        self::assertInstanceOf(ResultRepository::class, $this->repository);
        self::assertInstanceOf(Countable::class, $this->repository);
    }

    public function testSavesAndFindsResult(): void
    {
        $key = ForkKey::root()->child('a');
        $result = Result::succeeded($key, 42);

        $this->repository->save($result);

        self::assertSame($result, $this->repository->find($key));
        self::assertTrue($this->repository->has($key));
    }

    public function testFindReturnsNullForUnknownKey(): void
    {
        self::assertNull($this->repository->find(ForkKey::of('missing')));
        self::assertFalse($this->repository->has(ForkKey::of('missing')));
    }

    public function testSaveOverwritesResultForSameKey(): void
    {
        $key = ForkKey::of('a');
        $pending = Result::pending($key);
        $succeeded = Result::succeeded($key, 'done');

        $this->repository->save($pending);
        $this->repository->save($succeeded);

        self::assertSame($succeeded, $this->repository->find($key));
        self::assertSame(1, $this->repository->count());
    }

    public function testKeysAreMatchedStructurally(): void
    {
        $stored = ForkKey::root('app')->child('fetch')->child('user');

        $this->repository->save(Result::succeeded($stored, 'ok'));

        $lookup = ForkKey::root('app')->child('fetch')->child('user');

        self::assertSame('app/fetch/user', $lookup->path());
        self::assertTrue($this->repository->has($lookup));
        self::assertSame('ok', $this->repository->find($lookup)?->unwrap());
    }

    public function testForgetRemovesResult(): void
    {
        $key = ForkKey::of('a');
        $result = Result::succeeded($key, 1);
        $this->repository->save($result);

        self::assertSame($result, $this->repository->forget($key));
        self::assertFalse($this->repository->has($key));
        self::assertNull($this->repository->forget($key));
    }

    public function testAllReturnsListInInsertionOrder(): void
    {
        $first = Result::pending(ForkKey::of('a'));
        $second = Result::succeeded(ForkKey::of('b'), 2);

        $this->repository->save($first);
        $this->repository->save($second);

        $all = $this->repository->all();

        self::assertTrue(array_is_list($all));
        self::assertSame([$first, $second], $all);
    }

    public function testChildrenOfReturnsDirectChildrenOnly(): void
    {
        $root = ForkKey::root();
        $a = Result::succeeded($root->child('a'), 'a');
        $aChild = Result::succeeded($root->child('a')->child('c'), 'c');
        $b = Result::succeeded($root->child('b'), 'b');

        $this->repository->save($a);
        $this->repository->save($aChild);
        $this->repository->save($b);

        self::assertSame([$a, $b], $this->repository->childrenOf($root));
        self::assertSame([$aChild], $this->repository->childrenOf($root->child('a')));
    }

    public function testChildrenOfReturnsEmptyArrayForLeafAndUnknownParent(): void
    {
        $this->repository->save(Result::succeeded(ForkKey::of('a'), 1));

        self::assertSame([], $this->repository->childrenOf(ForkKey::of('a')));
        self::assertSame([], $this->repository->childrenOf(ForkKey::of('unknown')));
    }

    public function testCount(): void
    {
        self::assertSame(0, $this->repository->count());

        $this->repository->save(Result::pending(ForkKey::of('a')));
        $this->repository->save(Result::pending(ForkKey::of('b')));

        self::assertSame(2, $this->repository->count());
        self::assertCount(2, $this->repository);
    }

    public function testClearRemovesEverything(): void
    {
        $key = ForkKey::of('a');
        $this->repository->save(Result::succeeded($key, 1));
        $this->repository->save(Result::failed($key->child('b'), new \RuntimeException('boom')));

        $this->repository->clear();

        self::assertSame(0, $this->repository->count());
        self::assertSame([], $this->repository->all());
        self::assertFalse($this->repository->has($key));
        self::assertSame([], $this->repository->childrenOf($key));
    }
}
