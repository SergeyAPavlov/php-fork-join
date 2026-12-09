# fj

Skeleton of a small PHP library.

## Requirements

- PHP 8.1 or newer

## Installation

```bash
composer require acme/fj
```

## Usage

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use Acme\Fj\ForkJoin;
use Acme\Fj\Repository\InMemoryResultRepository;

$fj = new ForkJoin(new InMemoryResultRepository());

$a = $fj->fork(fn () => 20, 'a');
$b = $fj->fork(fn () => 22, 'b');
echo $a->join() + $b->join(); // 42

$results = $fj->all([
    'seg-0' => fn () => array_sum([1, 2, 3]),
    'seg-1' => fn () => array_sum([4, 5]),
]);

$results->values();      // ['seg-0' => 6, 'seg-1' => 9]
$results->failures();    // [] — проход не прерывается
$results->hasFailures(); // false
```

### API

- `ForkJoin::fork(callable $work, ?string $key = null, ?ForkKey $parent = null): Fork` —
  кладёт `pending` в репозиторий, **сразу** выполняет работу, сохраняет `succeeded` / `failed`
  и возвращает ручку. Ошибка из `fork()` не вылетает.
- `ForkJoin::invoke(callable $work, ?string $key = null): mixed` — `fork()` + `join()`,
  бросает `TaskFailed`.
- `ForkJoin::all(array $tasks): Results` — выполняет задачи по порядку; упавшая задача
  не прерывает проход, её ошибка попадает в `failures()`.
- `ForkJoin::repository(): ResultRepository` — точка наблюдаемости: `find()`, `has()`,
  `all()`, `childrenOf()`, `count()`.
- `Fork::key()`, `Fork::result()`, `Fork::join()` — ключ, снимок `Result` и значение
  (`TaskFailed` для упавшего форка, `ResultNotReady` если результата нет).
- `Results` — `Countable` + `IteratorAggregate`: `get()`, `has()`, `values()`,
  `failures()`, `hasFailures()`, `unwrap()` (значения либо `JoinException` со всеми ошибками).
- `ForkKey::root()`, `ForkKey::of()`, `ForkKey::child()`, `path()` — например
  `root/fetch-user/avatar`; ключ иммутабелен, `equals()` сравнивает структуру.
- Исключения `TaskFailed`, `ResultNotReady`, `JoinException` реализуют маркер
  `Acme\Fj\Exceptions\ForkJoinException`.

Библиотека синхронная: асинхронности, таймаутов и вложенных форков нет — «форк»
означает отдельную единицу работы с собственным результатом в репозитории.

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
