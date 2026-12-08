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

// Library classes live under the Acme\Fj namespace.
```

## Development

```bash
composer install
composer test
```

A runnable demo sits in `examples/` — it is not shipped with the package:

```bash
php -S localhost:8000 -t examples/public
```

## License

MIT.
