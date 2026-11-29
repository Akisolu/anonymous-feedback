---
paths:
  - "**/*.php"
  - "**/composer.json"
---
# PHP Coding Style (local adaptation)

> Local adaptation of the global `php/coding-style.md` rule for `anonymous-feedback`. Precedence: this file and `RULES.md` over general EGC rules. Global skills are consumed from EGC, not copied into the repo.

## Official project standard
- Format with **Laravel Pint**, `laravel` preset (`pint.json`) and `declare_strict_types`. Do not use PHP-CS-Fixer or PSR-12 as an alternative standard.
- `declare(strict_types=1);` mandatory right after `<?php` in every PHP file.
- Strict typing on properties, parameters and return types; analysis with **PHPStan level 6+** (`phpstan.neon`, `src/` and `tests/`).
- Official commands (always in Docker): `docker compose exec app composer fix`, `docker compose exec app composer lint`, `docker compose exec app composer stan`.

## Environment
- Every execution of PHP, Composer, PHPUnit, Pint or PHPStan goes through `docker compose exec app ...`. Do not assume PHP/Composer on the host.
- `vendor/` is in `.gitignore`: run `docker compose exec app composer install` before any verification.
- Configuration comes from `.env` (copy of `.env.example`); never commit secrets.

## Applied architecture
- Thin Controllers: transport, validation, serialisation and HTTP status codes. Business rules in Services; persistence only through `FeedbackRepositoryInterface`.
- Forbidden in Controllers and Services: instantiating `Feedback`, using `Capsule`, executing SQL or using `PDO`. Resolve dependencies in `config/container.php` (PHP-DI).
- Critical guardrail: do not modify `public/index.php` or create/wire `config/routes.php` unless explicitly requested in the current prompt.

## Immutability, imports and errors
- Prefer `readonly` properties and DTOs for payloads crossing layers; arrays only for simple maps.
- Explicit `use` statements for classes, interfaces and traits. Avoid the global namespace unless explicitly decided.
- Throw exceptions for exceptional states; do not hide failures by returning `false`/`null`.
- Validate and convert HTTP input before it reaches domain logic.

## Global references (do not copy)
- Skills: `laravel-patterns`, `backend-patterns`, `tdd-workflow`.
- Subagents: `@code-architect`, `@code-reviewer`.
