# php-fork-join

[English](README.md) | **Русский**

Синхронный fork-join для PHP: каждая задача — отдельный форк со своим результатом
в подключаемом репозитории. Упавшая задача не прерывает весь проход.

## Требования

- PHP 8.1 или новее

## Установка

```bash
composer require sergeyapavlov/php-fork-join
```

## Использование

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
  сохраняет `pending`, **сразу** выполняет работу, записывает `succeeded` / `failed`
  и возвращает ручку. Ошибка работы не вылетает из `fork()`.
- `ForkJoin::invoke(callable $work, ?string $key = null): mixed` — `fork()` + `join()`,
  бросает `TaskFailed`.
- `ForkJoin::all(array $tasks): Results` — выполняет задачи по порядку; упавшая задача
  не прерывает проход, её ошибка попадает в `failures()`.
- `ForkJoin::repository(): ResultRepository` — точка наблюдаемости: `find()`, `has()`,
  `all()`, `childrenOf()`, `count()`.
- `Fork::key()`, `Fork::result()`, `Fork::join()` — ключ, снимок `Result` и значение
  (`TaskFailed` для упавшего форка, `ResultNotReady`, если результата нет).
- `Results` — `Countable` + `IteratorAggregate`: `get()`, `has()`, `values()`,
  `failures()`, `hasFailures()`, `unwrap()` (значения либо `JoinException` со всеми ошибками).
- `ForkKey::root()`, `ForkKey::of()`, `ForkKey::child()`, `path()` — например
  `root/fetch-user/avatar`; ключи иммутабельны, `equals()` сравнивает структуру.
- Исключения `TaskFailed`, `ResultNotReady`, `JoinException` реализуют маркер
  `SergeyAPavlov\PhpForkJoin\Exceptions\ForkJoinException`.

Библиотека синхронная: асинхронности, таймаутов и вложенных форков нет — «форк»
означает отдельную единицу работы с собственным результатом в репозитории.

## Разработка

```bash
composer install
composer test
```

Запускаемое демо лежит в `examples/` и в пакет не входит:

```bash
php -S localhost:8000 -t examples/public
```

Откройте <http://localhost:8000/fork-join> — демонстрация fork-join: сегменты
обрабатываются через `ForkJoin::all()`, один сегмент падает намеренно, ошибки
показываются отдельным блоком.

## Лицензия

MIT.
