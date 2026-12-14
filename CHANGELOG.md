# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [0.1.0] - 2026-12-14

First public release.

### Added

- `ForkJoin` facade: `fork()`, `invoke()`, `all()`, `repository()`.
- `Fork` handle: `key()`, `result()`, `join()`.
- `State` enum, `ForkKey` value object and immutable `Result` snapshot.
- `Results` collection: `get()`, `has()`, `values()`, `failures()`, `hasFailures()`,
  `unwrap()`.
- `ResultRepository` interface and `InMemoryResultRepository`.
- Exceptions `TaskFailed`, `ResultNotReady`, `JoinException` behind the
  `ForkJoinException` marker.
- Runnable demo in `examples/` (not shipped with the package).
- GitHub Actions CI (PHP 8.1–8.4, PHPStan level 8, php-cs-fixer), `CONTRIBUTING.md` and
  `SECURITY.md`.

[Unreleased]: https://github.com/SergeyAPavlov/php-fork-join/compare/v0.1.0...HEAD
[0.1.0]: https://github.com/SergeyAPavlov/php-fork-join/releases/tag/v0.1.0
