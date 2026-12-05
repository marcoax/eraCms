# Contributing to eraCms

Fork the public repository, then follow the [installation guide](docs/installation.md) in your clone. Keep Composer development dependencies installed. Use PHP's PDO SQLite extension for the default test suite and a disposable MySQL database for MySQL-specific checks. Never point tests at a live site.

```sh
php artisan test --compact
composer pint:check
vendor/bin/phpstan clear-result-cache
composer analyse
pnpm test:js
pnpm lint:check
pnpm types:check
pnpm run build
```

Run `composer pint` to fix PHP formatting. Use [`composer.json`](composer.json) and [`package.json`](package.json) for the available checks. For changes to the installation schema, update both the migrations and `db/era_install.sql` and run `php artisan eracms:schema-parity` against a disposable MySQL instance.

Read the [path-scoped project rules](.ai/rules/index.md) and [glossary](GLOSSARY.md). Write issues, pull requests, code comments, and documentation in English. Keep changes focused, add meaningful regression coverage for behavior changes, and open a pull request against `main`. Required CI checks must pass before merging.

Follow the [Code of Conduct](CODE_OF_CONDUCT.md). Report vulnerabilities privately as described in the [Security Policy](SECURITY.md).
