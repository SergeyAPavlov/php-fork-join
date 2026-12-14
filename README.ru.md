# php-fork-join

[English](README.md) | **Русский**

[![Latest Version](https://img.shields.io/packagist/v/sergeyapavlov/php-fork-join.svg)](https://packagist.org/packages/sergeyapavlov/php-fork-join)
[![CI](https://github.com/SergeyAPavlov/php-fork-join/actions/workflows/ci.yml/badge.svg)](https://github.com/SergeyAPavlov/php-fork-join/actions/workflows/ci.yml)
[![PHP Version](https://img.shields.io/packagist/php-v/sergeyapavlov/php-fork-join.svg)](https://packagist.org/packages/sergeyapavlov/php-fork-join)
[![License](https://img.shields.io/packagist/l/sergeyapavlov/php-fork-join.svg)](LICENSE)

Синхронный fork-join для PHP: каждая задача — отдельный форк со своим результатом
в подключаемом репозитории. Упавшая задача не прерывает весь проход.

## Требования

- PHP 8.1 или новее

## Установка

```bash
composer require sergeyapavlov/php-fork-join
```

Страница на Packagist: <https://packagist.org/packages/sergeyapavlov/php-fork-join>.

## Использование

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
$results->failures();    // [] — упавшая задача не прерывает проход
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

### Свой репозиторий результатов

`InMemoryResultRepository` — только вариант по умолчанию. Реализуйте
`SergeyAPavlov\PhpForkJoin\Repository\ResultRepository`, чтобы хранить результаты в БД,
кэше или журнале:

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

`ForkJoin` и `Fork` никогда не обращаются к хранилищу напрямую: каждое чтение и запись
идут через репозиторий, поэтому своя реализация видит весь жизненный цикл (`pending` →
`succeeded` / `failed`) и годится для журналирования или персистентности.

## Примеры

- [docgen](https://github.com/SergeyAPavlov/docgen) — пример реализации шаблона и
  минимальный демо-генератор сайта документации на этой библиотеке:
  [код](https://github.com/SergeyAPavlov/docgen),
  [живое демо](https://sergeyapavlov.github.io/docgen/).
- [forkgen](https://github.com/SergeyAPavlov/forkgen-ssg) — пример использования
  библиотеки в генераторе статических сайтов.

## Версионирование

Пакет следует [Semantic Versioning](https://semver.org/spec/v2.0.0.html), изменения
перечислены в [CHANGELOG.md](CHANGELOG.md). Версии ниже 1.0 ещё могут менять публичный
API, ломающие изменения всегда описаны в журнале. Публичный API — всё в пространстве
имён `SergeyAPavlov\PhpForkJoin`.

## Разработка

```bash
composer install
composer test   # PHPUnit
composer stan   # PHPStan, уровень 8
composer cs     # php-cs-fixer, PER-CS 2.0 (dry run)
composer cs:fix # применить исправления стиля
```

Запускаемое демо лежит в `examples/` и в пакет не входит:

```bash
php -S localhost:8000 -t examples/public
```

Откройте <http://localhost:8000/fork-join> — демонстрация fork-join: сегменты
обрабатываются через `ForkJoin::all()`, один сегмент падает намеренно, ошибки
показываются отдельным блоком.

Порядок работы описан в [CONTRIBUTING.md](CONTRIBUTING.md), сообщения об уязвимостях —
в [SECURITY.md](SECURITY.md).

## Лицензия

MIT. См. [LICENSE](LICENSE).
