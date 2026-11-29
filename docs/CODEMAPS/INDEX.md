# Backend / API Codemap

**Last Updated:** 2026-11-29
**Entry Points:** `public/index.php` (prototype HTTP), `config/container.php` (PHP-DI bootstrap), `bin/migrate.php` (schema replay), `phpunit.xml` (test bootstrap)
**Scope:** `src/`, `config/`, `tests/`, `public/`, `bin/`, `schema.sql`, `seed.sql`

> Generated from the current source. `config/routes.php` **does not exist**; `nikic/fast-route` is installed but unused. `public/index.php` is intentionally **not** wired to `FeedbackController` (see `RULES.md`, ADR-4 in `MEMORY.md`).

## Architecture

```
HTTP client
   |
   +-- today --> public/index.php -- if GET /ping | POST /api/feedbacks --> PDO --> PostgreSQL
   |
   +-- target --> FeedbackController::store(Request)
                    +-- RateLimitKeyGenerator --> RATE_LIMIT_SALT + UTC day
                     +-- RateLimiter --> Predis\Client --> Redis (INCR / EXPIRE)
                    +-- FeedbackRepositoryInterface
                          --> FeedbackRepository --> Feedback (Eloquent) --> PostgreSQL
```

`config/container.php` is the only place production dependencies are resolved: `config`, `PDO`, `Capsule`, `Predis\Client`, `RateLimiter`, `RateLimitKeyGenerator`, `FeedbackRepositoryInterface`, `FeedbackController`. `Capsule::setAsGlobal()/bootEloquent()` lives only in the repository factory.

## Key Modules

| Module | Purpose | Exports / API | Dependencies |
| --- | --- | --- | --- |
| `src/Controllers/FeedbackController.php` | HTTP transport: rate limit, validation, JSON | `__construct(FeedbackRepositoryInterface, RateLimiter, RateLimitKeyGenerator, ?int, ?int)`, `store(Request): JsonResponse` | `FeedbackRepositoryInterface`, `RateLimiter`, `RateLimitKeyGenerator`, Symfony `Request`/`JsonResponse` |
| `src/Services/RateLimiter.php` | Redis counter with TTL | `tooManyAttempts()`, `hit()`, `attempts()`, `resetAttempts()` | `Predis\Client` |
| `src/Services/RateLimitKeyGenerator.php` | Blind daily rate-limit key | `generate(string): string` | `RATE_LIMIT_SALT`, UTC day |
| `src/Repositories/FeedbackRepositoryInterface.php` | Persistence contract | `create(string): array`, `findById(int): ?array` | — |
| `src/Repositories/FeedbackRepository.php` | Eloquent implementation | same interface | `Feedback` model, global `Capsule` |
| `src/Models/Feedback.php` | Eloquent model | `Feedback::create()`, `Feedback::find()` | `illuminate/database` |
| `config/config.php` | Dotenv `safeLoad` + typed config array | `app`, `db`, `redis`, `rate_limit` | `vlucas/phpdotenv`, `$_ENV` (`DB_*`, `REDIS_*`, `RATE_LIMIT_*`) |
| `config/container.php` | PHP-DI definitions | `ContainerInterface` | PHP-DI, all of the above |
| `public/index.php` | Prototype router (`if` on `REQUEST_URI`) | `GET /ping`, `POST /api/feedbacks` (400/201/404) | `PDO` from container (direct SQL) |
| `bin/migrate.php` | Replays `schema.sql` inside a transaction | CLI output | `PDO` from container, `schema.sql` |
| `schema.sql` / `seed.sql` | Tables, FKs, trigger, indexes, initial rows / placeholder | SQL | PostgreSQL 16 |
| `tests/Support/FakeRedisClient.php` | In-memory Predis double | `incr`, `get`, `expire`, `del`, `flush` | `Predis\Client` (subclass) |

## Data Flow

1. `FeedbackController::__construct()` resolves `RATE_LIMIT_MAX_REQUESTS` / `RATE_LIMIT_DECAY` from `$_ENV` with `isset` + `!== ''` guards and a `max(1, ...)` floor (defaults `10` / `600`).
2. `store()` derives the key via `RateLimitKeyGenerator` as `feedback_rate_limit:sha256(IP + UTC day + RATE_LIMIT_SALT)` and calls `RateLimiter::tooManyAttempts()` → `429` when true.
3. JSON body is decoded; `message` must be a trimmed string of 1–1000 chars → `422` otherwise.
4. `RateLimiter::hit()` increments the key and sets the TTL only on the first hit.
5. `FeedbackRepositoryInterface::create()` persists via Eloquent; response is `201` with `status: success` and `data`.
6. Any later `state_id` change fires the plpgsql trigger `feedback_state_change()` → row in `feedback_records`, using `current_setting('app.current_user_id')` with fallback `1`.

## Database

`users`, `states`, `feedbacks` (PK `feedback_id`, `state_id` default `1`, `created_at`), `feedback_records` (audit). Seeds: four states (`unread`, `read`, `archived`, `deleted`) and the `system` user. Trigger `trg_audit_feedback_state` is `AFTER UPDATE FOR EACH ROW`; indexes on `feedbacks.state_id` and `feedback_records.feedback_id`. `seed.sql` is a placeholder (`-- placesholder`) mounted by Docker at init.

## Tests

- `tests/Unit/FeedbackControllerTest.php` — `createMock` doubles; 201 / 422 (empty, too long) / 429 and `$_ENV` fallback cases.
- `tests/Unit/RateLimiterTest.php` — `FakeRedisClient`; under limit, blocked, reset, TTL only for existing keys.
- `tests/Integration/DatabaseConnectionTest.php`, `FeedbackRepositoryTest.php`, `FeedbackMigrationTest.php` — extend `IntegrationTestCase`, which converts `PDOException` into `markTestSkipped`.
- `tests/Integration/FeedbackControllerTest.php` — extends `TestCase` directly (real PostgreSQL/Redis; limits derived from `$_ENV`).

A skipped test is **not** green: verify `db` and `redis` are healthy. DoD: `docker compose exec app composer check` (Pint `--test` → PHPStan level 6 → PHPUnit `--testdox`). `require-dev` currently declares only PHPUnit; install Pint and PHPStan with `docker compose exec app composer require --dev laravel/pint phpstan/phpstan`.

## External Dependencies

| Package | Version constraint | Role |
| --- | --- | --- |
| `symfony/http-foundation` | `^6.3` | `Request`, `JsonResponse`, HTTP status constants |
| `php-di/php-di` | `^7.0` | DI container |
| `illuminate/database` | `^10.0` | Eloquent ORM (standalone Capsule) |
| `predis/predis` | `^2.2` | Redis client |
| `vlucas/phpdotenv` | `^5.5` | `.env` loading |
| `nikic/fast-route` | `^1.3` | Installed, unused |
| `phpunit/phpunit` | `^13.2` | Only `require-dev` dependency |

Runtime (Docker): `php:8.4-cli-alpine`, `postgres:16-alpine`, `redis:alpine`.

## Related Documentation

- `AGENTS.md` — operating manual and commands.
- `RULES.md` — hard architecture, style and testing rules.
- `MEMORY.md` — ADRs and backlog.
- `docs/FLOWCHART.md` / `docs/FLOWCHART.es.md` — target flows (Flow 1 is the implemented contract).
- `docs/REQUIREMENTS.md` / `docs/FEATURE.md` — target requirements/specs (Owner dashboard not implemented).
