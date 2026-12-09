# php-fork-join

**English** | [Русский](README.RU.MD)

Synchronous fork-join for PHP: every task is a separate fork with its own result
stored in a pluggable repository. A failed task never breaks the whole run.

## Requirements

- PHP 8.1 or newer

## Installation

```bash
composer require sergeyapavlov/php-fork-join
```

## Usage

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use SergeyAPavlov\PhpForkJoin\ForkJoin;
use SergeyAPavlov\PhpForkJoin\Repository\InMemoryResultRepository;

$fj = new ForkJoin(new InMemoryResultRepository());

$a = $fj->fork(fn () => 20, 'a');
$b = $fj->fork(fn () => 22, 'b');
echo $a->join() + $b->join(); // 42

$results = $fj->all([
    'seg-0' => fn () => array_sum([1, 2, 3]),
    'seg-1' => fn () => array_sum([4, 5]),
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

## Development

```bash
composer install
composer test
```

A runnable demo sits in `examples/` — it is not shipped with the package:

```bash
php -S localhost:8000 -t examples/public
```

Open <http://localhost:8000/fork-join> for a fork-join demo: segments are processed
via `ForkJoin::all()`, one segment fails on purpose, failures are shown separately.

## License

MIT.
