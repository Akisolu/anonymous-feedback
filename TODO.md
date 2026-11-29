# Pending setup

## Install PHP quality tools as dev dependencies

`composer.json` already defines the `lint`, `fix`, `stan`, `test` and `check` scripts, but `laravel/pint` and `phpstan/phpstan` are not declared in `require-dev` yet. Install them from the app container so `composer.json` and `composer.lock` stay in sync:

```bash
docker compose exec app composer require --dev laravel/pint phpstan/phpstan
docker compose exec app composer check
```

Until this step is done, `composer lint`, `composer stan` and `composer check` will fail because the `pint` and `phpstan` binaries are missing.
