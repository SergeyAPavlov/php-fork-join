# Contributing

Issues and pull requests are welcome.

## Requirements

- PHP 8.1 or newer
- Composer 2

## Workflow

1. Fork the repository and create a branch from `master`.
2. Install dependencies: `composer update` (the repository does not commit
   `composer.lock`, so `update` is used to pull dev dependencies too).
3. Make the change and cover it with tests.
4. Run the checks:

   ```bash
   composer test   # PHPUnit
   composer stan   # PHPStan level 8
   composer cs     # php-cs-fixer, PER-CS 2.0 (dry run)
   ```

5. Commit, push and open a pull request.

Code, comments, tests and the English documentation are written in English;
`README.ru.md` mirrors `README.md`. The demo in `examples/` is not part of the package
and has its own tests in `examples/tests/`.

## Code style

`composer cs:fix` applies the project style (PER-CS 2.0). Please keep `composer cs`
green and keep PHPStan happy without adding ignores to `phpstan.neon.dist` unless they
are really unavoidable.

## Tests

Every behaviour change needs a test in `tests/`. CI runs the suite on PHP 8.1–8.4, so
do not use syntax or functions newer than PHP 8.1.
