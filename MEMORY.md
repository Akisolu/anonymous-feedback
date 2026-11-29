# MEMORY.md — Decision log, living context and intentional debt

Snapshot: 2026-11-29. Record of decisions already made, so they are not repeated. Rules live in `RULES.md`; commands live in `AGENTS.md`.

## Design decisions (brief ADRs)

**ADR-1 — Hardening `$_ENV` and the `max(1, ...)` floor in `FeedbackController`.**
The constructor checks `isset($_ENV[...]) && $_ENV[...] !== ''` before casting, uses defaults `10`/`600`, and applies `max(1, ...)` both to the environment value and to the injected parameter. Reason: `(int) ''` is `0`, which would cause an immediate `429` (`tooManyAttempts(..., 0)`) and a TTL of `0` in Redis (`EXPIRE` with 0 deletes the key). See `src/Controllers/FeedbackController.php`.

**ADR-2 — Dynamic limits in the controller integration test.**
`tests/Integration/FeedbackControllerTest.php` computes `$maxRequests` from `$_ENV` with the same guard and floor instead of using a fixed constant. Reason: if configuration changes, the 429 scenario must remain valid and must reflect the same contract as the unit suite.

**ADR-3 — Capsule removed from the `FeedbackController` factory.**
The `$c->get(Capsule::class)` call was removed from the controller factory in `config/container.php`. The controller only needs `FeedbackRepositoryInterface` and `RateLimiter`. `setAsGlobal()` / `bootEloquent()` remains in the `FeedbackRepositoryInterface` factory because Eloquent models depend on that global connection. Reason: reduce coupling and keep the bootstrap in the layer that needs it.

**ADR-4 — HTTP entrypoint intentionally left unwired.**
`public/index.php` keeps its `if` routing and direct PDO insert; `config/routes.php` does not exist yet, even though `nikic/fast-route` is installed. Reason: stabilise the domain, DI and quality tooling before exposing the HTTP layer. It will only change on explicit request.

**ADR-5 — Hashed rate-limit keys for BN-02.**
`Akisolu\AnonymousFeedback\Services\RateLimitKeyGenerator` derives the Redis key as `feedback_rate_limit:sha256(IP|UTC day|RATE_LIMIT_SALT)`; `FeedbackController` no longer stores the raw IP. The UTC day rotates automatically and the existing Redis TTL still applies. Reason: BN-02 forbids plain-text IP persistence and requires a blind daily salt; `RATE_LIMIT_SALT` is mandatory and CI supplies `ci-test-salt`.

## Current state (snapshot)
- **Implemented with unit/integration tests written:** `FeedbackController` (201/422/429), `RateLimiter`, `RateLimitKeyGenerator` (hashed daily key), `FeedbackRepositoryInterface` + `FeedbackRepository`, `Feedback` model, the PHP-DI container in `config/container.php`, and the audit trigger in `schema.sql`. `composer check` has not been executed here yet; see `TODO.md`.
- **DX configured:** `pint.json` (`laravel` preset + `declare_strict_types`), `phpstan.neon` (level 6, `src/` and `tests/`) and scripts `composer lint|fix|stan|test|check`. Note: `require-dev` currently declares only `phpunit/phpunit`; install `laravel/pint` and `phpstan/phpstan` with `composer require --dev` before running `composer check`.
- **Still unwired:** `public/index.php` to `FeedbackController`/`FastRoute`; `config/routes.php` does not exist yet. The prototype already loads the PHP-DI container and resolves `PDO` from it.

## Immediate backlog
1. Create `config/routes.php` with `FastRoute` and dispatch from `public/index.php` through the PHP-DI container (only on explicit request).
2. End-to-end HTTP tests for the `201`, `422` and `429` scenarios.
3. Iterations towards Laravel patterns: Form Requests / dedicated validators, centralised HTTP exception handling and middlewares.

## Maintenance
Update this file whenever an architectural decision is made or a backlog milestone is completed. Do not duplicate rules here (they go in `RULES.md`) or commands (they go in `AGENTS.md`).
