# AGENTS.md — Operating manual and onboarding

Entry point for any agent. **Read `RULES.md` before writing code** and consult `MEMORY.md` for prior decisions, intentional debt and active constraints.

## Vision
REST API for anonymous feedback with a dual purpose: (1) a decoupled, TDD-tested backend built with 3-layer Clean Architecture; (2) a progressive bridge towards Laravel (standalone Eloquent, `laravel/pint`, Laravel conventions). Runtime: PHP 8.4 in Docker, PostgreSQL 16 + Redis.

## Architecture and directory map
Intended flow: `HTTP Request → FeedbackController → { RateLimitKeyGenerator (hashed key) → RateLimiter → Redis; FeedbackRepositoryInterface → FeedbackRepository → PostgreSQL } `. Detailed map: `docs/CODEMAPS/INDEX.md`.

- **`src/Controllers/`** — `Akisolu\AnonymousFeedback\Controllers\FeedbackController`: `store(Request): JsonResponse`; coordinates rate limiting (429), validation (422) and creation (201).
- **`src/Services/`** — `RateLimiter` (`INCR`/`EXPIRE` on Redis via `Predis\Client`) and `RateLimitKeyGenerator` (SHA-256 daily-salted key).
- **`src/Repositories/`** — `FeedbackRepositoryInterface` and its Eloquent implementation `FeedbackRepository`.
- **`src/Models/`** — `Feedback extends Model`: table `feedbacks`, PK `feedback_id`, `$timestamps = false`.
- **`config/`** — `config.php` (Dotenv `safeLoad`; keys `DB_*`, `REDIS_*`, `RATE_LIMIT_*`) and `container.php` (PHP-DI: `PDO`, `Capsule`, `Predis\Client`, `RateLimiter`, `RateLimitKeyGenerator`, `FeedbackRepositoryInterface`, `FeedbackController`). **`config/routes.php` does not exist yet.**
- **`tests/Unit/`** — isolated scenarios with mocks and `Tests\Support\FakeRedisClient`.
- **`tests/Integration/`** — scenarios with real PostgreSQL/Redis. `IntegrationTestCase` skips PostgreSQL (`PDOException`) connection failures; Redis/Predis failures surface as test errors. A skip is **not** green. `FeedbackControllerTest` extends `TestCase` directly.
- **`tests/Support/`** — `FakeRedisClient` (in-memory Predis double).
- **`public/index.php`** — prototype entrypoint: `if` checks on `$_SERVER['REQUEST_URI']` (`GET /ping`, `POST /api/feedbacks`) with direct PDO insert. **Intentionally NOT wired to `FeedbackController`** (see `RULES.md`).
- **`bin/migrate.php` / `schema.sql` / `seed.sql`** — PostgreSQL schema with audit trigger; `seed.sql` is only a placeholder mounted by Docker at initialization.

## Environment and commands (Docker)
Copy `.env.example` to `.env` and fill in the values **before** starting Docker: the project-root `.env` supplies Compose's `${...}` interpolation values, and `env_file: .env` passes them into the services. Use the keys from `.env.example` and `config/config.php` (inside Docker, `DB_HOST=db` and `REDIS_HOST=redis`). `vendor/` is in `.gitignore`.

```bash
cp .env.example .env
# edit .env, then:
docker compose up -d --build
docker compose exec app composer install
# One-time only: require-dev currently declares only phpunit
docker compose exec app composer require --dev laravel/pint phpstan/phpstan

docker compose exec app composer fix     # Pint over src tests config
docker compose exec app composer check   # lint -> stan -> test (DoD)
docker compose exec app composer test -- --testsuite Unit
docker compose exec app composer test -- --filter test_blocks_requests_exceeding_limit
docker compose exec app php bin/migrate.php
```

## Expected workflow (TDD)
1. Read `RULES.md` and `MEMORY.md` before touching anything.
2. Write or adjust **first** the test in the matching suite: `tests/Unit` with mocks, `tests/Integration` with real services and limits derived from `$_ENV`.
3. Run that test and confirm it fails for the expected reason.
4. Implement the minimum in the right layer (Controller → Service / RepositoryInterface → Repository).
5. Run `composer fix` and then `composer check`. If any test is skipped, it is **not** green: check PostgreSQL/Redis.
6. Record in `MEMORY.md` every architectural decision or completed milestone.

## Pointers
- **`RULES.md`** — hard rules for architecture, style, testing, guardrails and DoD.
- **`MEMORY.md`** — brief ADRs, project snapshot, immediate backlog and maintenance.
- **`EGC_TOOLS.md`** — cheat sheet of global EGC tools (skills, agents and slash commands) consumed from the global installation and **not** copied into the repo.
- **`docs/CODEMAPS/INDEX.md`** — code map derived from the current repository state.
