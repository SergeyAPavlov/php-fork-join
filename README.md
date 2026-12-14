# php-fork-join

**English** | [Русский](README.ru.md)

[![Latest Version](https://img.shields.io/packagist/v/sergeyapavlov/php-fork-join.svg)](https://packagist.org/packages/sergeyapavlov/php-fork-join)
[![CI](https://github.com/SergeyAPavlov/php-fork-join/actions/workflows/ci.yml/badge.svg)](https://github.com/SergeyAPavlov/php-fork-join/actions/workflows/ci.yml)
[![PHP Version](https://img.shields.io/packagist/php-v/sergeyapavlov/php-fork-join.svg)](https://packagist.org/packages/sergeyapavlov/php-fork-join)
[![License](https://img.shields.io/packagist/l/sergeyapavlov/php-fork-join.svg)](LICENSE)

Synchronous fork-join for PHP: every task is a separate fork with its own result
stored in a pluggable repository. A failed task never breaks the whole run.

## Requirements

- PHP 8.1 or newer

## Installation

```bash
composer require sergeyapavlov/php-fork-join
```

Packagist page: <https://packagist.org/packages/sergeyapavlov/php-fork-join>.

## Usage

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use SergeyAPavlov\PhpForkJoin\ForkJoin;
use SergeyAPavlov\PhpForkJoin\Repository\InMemoryResultRepository;

$fj = new ForkJoin(new InMemoryResultRepository());

$a = $fj->fork(fn(): int => 20, 'a');
$b = $fj->fork(fn(): int => 22, 'b');
echo $a->join() + $b->join(); // 42

$results = $fj->all([
    'seg-0' => fn(): int => array_sum([1, 2, 3]),
    'seg-1' => fn(): int => array_sum([4, 5]),
]);

$results->values();      // ['seg-0' => 6, 'seg-1' => 9]
$results->failures();    // [] — a failed task does not stop the run
$results->hasFailures(); // false
```

### API

- `ForkJoin::fork(callable $work, ?string $key = null, ?ForkKey $parent = null): Fork` —
  stores `pending`, runs the work **immediately**, saves `succeeded` / `failed`
  and returns a handle. Errors from the work never escape `fork()`.
- `ForkJoin::invoke(callable $work, ?string $key = null): mixed` — `fork()` + `join()`,
  throws `TaskFailed`.
- `ForkJoin::all(array $tasks): Results` — runs tasks in order; a failed task
  does not stop the run, its error lands in `failures()`.
- `ForkJoin::repository(): ResultRepository` — observability point: `find()`, `has()`,
  `all()`, `childrenOf()`, `count()`.
- `Fork::key()`, `Fork::result()`, `Fork::join()` — the key, a `Result` snapshot and the
  value (`TaskFailed` for a failed fork, `ResultNotReady` when there is no result).
- `Results` — `Countable` + `IteratorAggregate`: `get()`, `has()`, `values()`,
  `failures()`, `hasFailures()`, `unwrap()` (values or `JoinException` with all errors).
- `ForkKey::root()`, `ForkKey::of()`, `ForkKey::child()`, `path()` — e.g.
  `root/fetch-user/avatar`; keys are immutable, `equals()` compares the structure.
- Exceptions `TaskFailed`, `ResultNotReady`, `JoinException` implement the
  `SergeyAPavlov\PhpForkJoin\Exceptions\ForkJoinException` marker.

The library is synchronous: no async, timeouts, or nested forks — a "fork" means a
separate unit of work with its own result in the repository.

### Custom result repository

`InMemoryResultRepository` is only the default. Implement
`SergeyAPavlov\PhpForkJoin\Repository\ResultRepository` to keep results in a database,
a cache or a log:

```php
use SergeyAPavlov\PhpForkJoin\ForkJoin;
use SergeyAPavlov\PhpForkJoin\Repository\ResultRepository;
use SergeyAPavlov\PhpForkJoin\Result\ForkKey;
use SergeyAPavlov\PhpForkJoin\Result\Result;

final class ArrayLogRepository implements ResultRepository
{
    /** @var array<string, Result> */
    private array $results = [];

    public function save(Result $result): void
    {
        $this->results[$result->key->path()] = $result;
    }

    public function find(ForkKey $key): ?Result
    {
        return $this->results[$key->path()] ?? null;
    }

    public function has(ForkKey $key): bool
    {
        return isset($this->results[$key->path()]);
    }

    public function forget(ForkKey $key): ?Result
    {
        $result = $this->find($key);
        unset($this->results[$key->path()]);

        return $result;
    }

    public function all(): array
    {
        return array_values($this->results);
    }

    public function childrenOf(ForkKey $parent): array
    {
        return array_values(array_filter(
            $this->results,
            static fn(Result $result): bool => $result->key->parent?->equals($parent) === true,
        ));
    }

    public function count(): int
    {
        return count($this->results);
    }

    public function clear(): void
    {
        $this->results = [];
    }
}

$fj = new ForkJoin(new ArrayLogRepository());
```

`ForkJoin` and `Fork` never touch storage directly: every read and write goes through the
repository, so a custom implementation sees the whole lifecycle (`pending` →
`succeeded` / `failed`) and can be used for logging or persistence.

## Examples

- [docgen](https://github.com/SergeyAPavlov/docgen) — an example template implementation and
  a minimal documentation site generator built on this library:
  [code](https://github.com/SergeyAPavlov/docgen),
  [live demo](https://sergeyapavlov.github.io/docgen/).
- [forkgen](https://github.com/SergeyAPavlov/forkgen-ssg) — an example of using the library
  in a static site generator.

## Versioning

The package follows [Semantic Versioning](https://semver.org/spec/v2.0.0.html); changes
are listed in [CHANGELOG.md](CHANGELOG.md). Versions below 1.0 may still change the
public API, breaking changes are always documented in the changelog. Everything in the
`SergeyAPavlov\PhpForkJoin` namespace is public API.

## Development

```bash
composer install
composer test   # PHPUnit
composer stan   # PHPStan level 8
composer cs     # php-cs-fixer, PER-CS 2.0 (dry run)
composer cs:fix # apply code style fixes
```

A runnable demo sits in `examples/` — it is not shipped with the package:

```bash
php -S localhost:8000 -t examples/public
```

Open <http://localhost:8000/fork-join> for a fork-join demo: segments are processed
via `ForkJoin::all()`, one segment fails on purpose, failures are shown separately.

See [CONTRIBUTING.md](CONTRIBUTING.md) for the workflow and
[SECURITY.md](SECURITY.md) for how to report a vulnerability.

## License

MIT. See [LICENSE](LICENSE).
