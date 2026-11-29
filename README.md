# Anonymous Feedback System

API for sending and storing anonymous comments. It is built with **native PHP** in a layered structure, uses **PostgreSQL** for persistence and audit logging, and uses **Redis** to enforce submission rate limiting. Dashboard/management features are still in design (see `docs/`).

## 🚀 Description

The domain layer implements request validation, PostgreSQL persistence and Redis rate limiting; the current HTTP prototype in `public/index.php` accepts `POST /api/feedbacks` but is not wired to those controller features yet. The administrator (`Owner`) login/dashboard described in `docs/` is a **target design, not implemented yet**.

> [!NOTE]
> 🚧 **Work in Progress**  
> The domain layer (controller, service, repository, Eloquent model), PHP-DI container and quality tooling are in place. The HTTP layer is still a prototype: `public/index.php` uses `if` routing and direct PDO, and is intentionally **not** wired to `FeedbackController`. `FastRoute` is installed but unused; `config/routes.php` does not exist.

## 🧩 Technologies used

- PHP 8.4 (Docker image `php:8.4-cli-alpine`)
- PostgreSQL 16 (`postgres:16-alpine` in Docker Compose)
- Redis (`redis:alpine` in Docker Compose)
- Composer, PHPUnit 13
- PHP-DI, Symfony HttpFoundation, Eloquent (`illuminate/database`), Predis, `vlucas/phpdotenv`
- FastRoute — installed but **not wired** yet

## 🧾 Behavior details

- Feedback submissions are anonymous and do not require authentication.
- `FeedbackController::store()` returns `422` for an empty/missing or >1000-char `message`, `429` when the rate limit is hit, and `201` on success.
- Status changes are audited in `feedback_records` by the PostgreSQL trigger `feedback_state_change()` (trigger present; admin workflow is planned).
- Redis applies a configurable per-client-IP limit via `feedback_rate_limit:<ip>` keys (defaults: 10 requests / 600 s). The IP is used only as a temporary Redis key; it is **not** persisted to PostgreSQL.
- The blind `SHA-256(IP + daily salt)` scheme in `docs/REQUIREMENTS.md` is a target rule, not current behavior.

## 🛠 Prerequisites

With Docker, only Docker and Docker Compose are required. For a local (non-Docker) install:

- PHP 8.4 with extensions: `pdo_pgsql`, `mbstring`, `json`, `xml`
- Composer `>= 2.0`
- PostgreSQL 15+ (16 in Docker), Redis Server
- `php-cli`, `php-xml`, `php-mbstring`, `php-pgsql`, `php-curl`
- `unzip`, `curl`, `redis-server`

## 📦 Project dependencies

- `PHP-DI` — production dependency resolution in `config/container.php`.
- `Symfony HttpFoundation` — `Request` / `JsonResponse` in `FeedbackController`.
- `illuminate/database` (Eloquent), `predis/predis`, `vlucas/phpdotenv` — persistence, Redis and env loading.
- `nikic/fast-route` — installed but unused (see ADR-4 in `MEMORY.md`).
- `phpunit/phpunit` — the only `require-dev` dependency today; Pint and PHPStan are configured but must be installed explicitly.

## 🧭 What each technology does in this project

- **PHP**: validates the JSON payload and returns JSON responses via Symfony HttpFoundation.
- **PostgreSQL**: stores users, states, feedbacks and audit records; `feedback_state_change()` writes to `feedback_records` on `state_id` changes.
- **Redis**: temporary counter with TTL (`INCR`/`EXPIRE`) for rate limiting; only the transient key holds the client IP.

## 📁 Project structure

- `src/Controllers/` — `FeedbackController` (transport: rate limit, validation, JSON responses).
- `src/Services/` — `RateLimiter` (Redis `INCR`/`EXPIRE`).
- `src/Repositories/` — `FeedbackRepositoryInterface` + Eloquent `FeedbackRepository`.
- `src/Models/` — `Feedback` (`feedbacks`, PK `feedback_id`, no timestamps).
- `config/` — `config.php` (Dotenv) and `container.php` (PHP-DI); `config/routes.php` does not exist.
- `public/index.php` — prototype `if` routing (`GET /ping`, `POST /api/feedbacks`) with direct PDO; not wired to the controller.
- `bin/migrate.php` + `schema.sql` — schema replay in a transaction; `seed.sql` is only a placeholder.
- `tests/Unit/`, `tests/Integration/`, `tests/Support/` — PHPUnit suites and in-memory `FakeRedisClient`.
- `docs/` — specifications; `docs/CODEMAPS/INDEX.md` — code map.
- `scripts/` — local PostgreSQL/Redis helpers.
- `.env.example`, `composer.json`, `composer.lock` — environment template and pinned dependencies.

## ⚙️ Environment configuration

Copy `.env.example` to `.env` (Docker Compose requires this file). The real keys are `APP_*`, `DB_*`, `REDIS_*` and `RATE_LIMIT_*`, read by `config/config.php`:

```env
DB_DRIVER=pgsql
DB_HOST=db          # "db" inside Docker, "localhost" for a local install
DB_PORT=5432
DB_DATABASE=feedback
DB_USERNAME=...
DB_PASSWORD=...
REDIS_HOST=redis    # "redis" inside Docker, "localhost" for a local install
REDIS_PORT=6379
RATE_LIMIT_MAX_REQUESTS=10
RATE_LIMIT_DECAY=600
RATE_LIMIT_SALT=replace-with-a-secret
```

The older `DATABASE_NAME` / `DATABASE_USER` / `DATABASE_PASSWORD` keys are obsolete.

## 🧪 Installation with Docker (Recommended)

1. Install Docker and Docker Compose (Composer runs inside the `app` container).
2. Build and start the containers:

```bash
docker compose up -d --build
docker compose exec app composer install
```

3. Quality gate (DoD): Pint (`--test`), PHPStan, PHPUnit. Pint and PHPStan are configured but not declared in `require-dev`, so install them once:

```bash
docker compose exec app composer require --dev laravel/pint phpstan/phpstan
docker compose exec app composer check
```

4. Use the API: `GET http://localhost:8000/ping` and `POST http://localhost:8000/api/feedbacks` with `{"message":"..."}` (prototype entrypoint). Inside the DB container: `docker compose exec db psql -U <DB_USERNAME> -d <DB_DATABASE>`. A skipped integration test does **not** count as green: check that `db` and `redis` are healthy.

Docker applies `schema.sql` and `seed.sql` automatically when the volume is created; do not run `bin/migrate.php` against an already initialized `db` service because the script is not idempotent. For a genuinely empty external database: `docker compose exec app php bin/migrate.php`. `seed.sql` is only a placeholder mounted by Docker at initialization.

## 🧪 Installation locally (without Docker)

1. Install system dependencies (the `scripts/setup.sh` script installs common Debian/Ubuntu packages):

```bash
bash scripts/setup.sh
```

2. Install PHP dependencies with Composer:

```bash
composer install
```

## 🗄️ PostgreSQL Setup Guide (Not required with Docker installation)

### 1. Create Database and User

Access PostgreSQL as the superuser:

```bash
sudo -u postgres psql
```

Create the application database and user:

```sql
CREATE DATABASE <database-name>;
CREATE USER <database_user> WITH PASSWORD 'secure_password_here';
```

### 2. Grant Permissions

Connect to the newly created database:

```sql
\c <database_name>
```

Grant the required schema permissions and default privileges:

```sql
-- Grant schema creation and usage (Required for PostgreSQL 15+)
GRANT ALL ON SCHEMA public TO <database_user>;
GRANT CONNECT ON DATABASE <database_name> TO <database_user>;
GRANT USAGE, CREATE ON SCHEMA public TO <database_user>;

-- Grant DML privileges on existing objects
GRANT SELECT, INSERT, UPDATE, DELETE ON ALL TABLES IN SCHEMA public TO <database_user>;
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO <database_user>;

-- Set default privileges for future tables and sequences
ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT SELECT, INSERT, UPDATE, DELETE ON TABLES TO <database_user>;
ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT USAGE, SELECT ON SEQUENCES TO <database_user>;
```

*(Optional alternative: `ALTER SCHEMA public OWNER TO <database_user>;`)*

### 3. Apply Schema and Initial Data

Execute the database migrations and seed files using TCP host binding (`-h 127.0.0.1`) to enforce password authentication:

```bash
psql -h 127.0.0.1 -U <database_user> -d <database_name> -f schema.sql
psql -h 127.0.0.1 -U <database_user> -d <database_name> -f seed.sql
```


## 🔥 Redis configuration

This project uses Redis to control the rate of message submissions. The `scripts/redis.sh` script can start, stop, and check the service.

Start Redis:

```bash
bash scripts/redis.sh --start
```

Check status:

```bash
bash scripts/redis.sh --status
```

Enter the Redis CLI:

```bash
bash scripts/redis.sh --cli
```

## 🧭 Usage (Do not use with Docker installation)

1. Start PostgreSQL:

```bash
bash scripts/database.sh --start
```

2. Start Redis:

```bash
bash scripts/redis.sh --start
```

3. Run your PHP server or the local development server according to the application configuration.

## 📌 Notes

- Make sure `.env` contains the correct values before starting the application.
- The audit trigger `feedback_state_change()` records state changes in `feedback_records`.
- The system is designed to preserve anonymity and not persist identity-linked data associated with messages.
