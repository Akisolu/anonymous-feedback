# RULES.md — Hard, non-negotiable rules

Rules only. Commands live in `AGENTS.md`; the rationale lives in `MEMORY.md`.

## Architecture
- Controller path: `HTTP Request → FeedbackController → (RateLimitKeyGenerator → RateLimiter → Redis) + (FeedbackRepositoryInterface → FeedbackRepository → PostgreSQL)`. `public/index.php` remains an intentionally disconnected prototype until explicitly requested.
- **Forbidden** in Controllers and Services: instantiating `Feedback` (Eloquent), using `Capsule`, executing SQL or using `PDO` directly. All persistence goes through `FeedbackRepositoryInterface`.
- **Forbidden** to resolve production dependencies outside `config/container.php`. In particular, do not call `$c->get(Capsule::class)` from controllers or controller factories: the global Eloquent bootstrap lives only in the `FeedbackRepositoryInterface` factory.
- Exact PSR-4 namespaces: `Akisolu\AnonymousFeedback\` → `src/`, `Tests\` → `tests/`.

## Code and style (Laravel standard)
- `declare(strict_types=1);` mandatory right after `<?php` in every PHP file.
- Strict typing on properties, parameters and return types. Code must be clean for **PHPStan level 6+** (`phpstan.neon` analyses `src/` and `tests/`); fix issues with phpdoc/annotations, without changing business logic.
- Format exclusively with **Laravel Pint** (`pint.json`, `laravel` preset + `declare_strict_types`). Never format by hand.

## Testing
- Maintain scenario parity between `tests/Unit` and `tests/Integration` (creation 201, validation 422, rate limit 429).
- Unit tests: one independent mock per case (`createMock`) and `Tests\Support\FakeRedisClient`. No real PostgreSQL or Redis.
- Integration tests: real services. Derive limits from `$_ENV` using the same guard as the controller (`isset`, `!== ''`, `max(1, ...)`). **Never hardcode** `10` / `600` as expectations.
- `phpunit.xml` enables `failOnWarning`, `failOnRisky` and strict output: no warnings, no risky tests, no accidental output.

## Guardrails (scope)
- **DO NOT modify `public/index.php`** and **do not create or wire `config/routes.php`** unless the current prompt explicitly requests it. Today both are intentionally disconnected from `FeedbackController`; `nikic/fast-route` is installed but unused.
- Do not replace PostgreSQL with SQLite/MySQL in tests: `schema.sql` uses SERIAL, `ON CONFLICT DO NOTHING` and the plpgsql trigger `feedback_state_change()`.
- Do not change `schema.sql` or the trigger semantics without a decision recorded in `MEMORY.md`.

## Definition of Done
- No change is complete without `docker compose exec app composer check` passing 100%, in this order: `@lint` (Pint `--test`) → `@stan` (PHPStan) → `@test` (PHPUnit `--testdox`).
- A test marked as *skipped* does **not** count as green: verify that `db` and `redis` are healthy before closing the task.
