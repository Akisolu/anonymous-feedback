# AGENTS.md — Manual operativo y onboarding

Punto de entrada para cualquier agente. **Leer `RULES.md` antes de escribir código** y consultar `MEMORY.md` para conocer decisiones previas, deuda intencional y restricciones activas.

## Visión
API REST de feedback anónimo con doble propósito: (1) backend desacoplado y probado con TDD bajo Clean Architecture de 3 capas; (2) puente pedagógico progresivo hacia Laravel (Eloquent standalone, `laravel/pint`, convenciones Laravel). Runtime: PHP 8.4 en Docker, PostgreSQL 16 + Redis.

## Mapa de arquitectura y directorios
Flujo previsto: `HTTP Request → Controller → Service (RateLimiter) + FeedbackRepositoryInterface → FeedbackRepository → PostgreSQL / Redis`. Mapa detallado: `docs/CODEMAPS/INDEX.md`.

- **`src/Controllers/`** — `Akisolu\AnonymousFeedback\Controllers\FeedbackController`: `store(Request): JsonResponse`; coordina rate limit (429), validación (422) y creación (201).
- **`src/Services/`** — `Akisolu\AnonymousFeedback\Services\RateLimiter`: `INCR`/`EXPIRE` sobre Redis mediante `Predis\Client`.
- **`src/Repositories/`** — `FeedbackRepositoryInterface` y su implementación Eloquent `FeedbackRepository`.
- **`src/Models/`** — `Feedback extends Model`: tabla `feedbacks`, PK `feedback_id`, `$timestamps = false`.
- **`config/`** — `config.php` (Dotenv `safeLoad`; claves `DB_*`, `REDIS_*`, `RATE_LIMIT_*`) y `container.php` (PHP-DI: `PDO`, `Capsule`, `Predis\Client`, `RateLimiter`, `FeedbackRepositoryInterface`, `FeedbackController`). **`config/routes.php` aún no existe.**
- **`tests/Unit/`** — escenarios aislados con mocks y `Tests\Support\FakeRedisClient`.
- **`tests/Integration/`** — escenarios con PostgreSQL/Redis reales. Las clases que extienden `IntegrationTestCase` convierten fallos de conexión en *skip* (un skip **no** es verde); `FeedbackControllerTest` extiende `TestCase` directamente.
- **`tests/Support/`** — `FakeRedisClient` (doble en memoria de Predis).
- **`public/index.php`** — entrypoint prototipo: `if` sobre `$_SERVER['REQUEST_URI']` (`GET /ping`, `POST /api/feedbacks`) con inserción PDO directa. **Intencionalmente NO cableado al `FeedbackController`** (ver `RULES.md`).
- **`bin/migrate.php` / `schema.sql` / `seed.sql`** — esquema PostgreSQL con trigger de auditoría; `seed.sql` es solo placeholder y Docker lo monta en la inicialización.

## Entorno y comandos (Docker)
```bash
docker compose up -d --build
docker compose exec app composer install
# Una sola vez: hoy require-dev solo declara phpunit
docker compose exec app composer require --dev laravel/pint phpstan/phpstan

docker compose exec app composer fix     # Pint sobre src tests config
docker compose exec app composer check   # lint -> stan -> test (DoD)
docker compose exec app composer test -- --testsuite Unit
docker compose exec app composer test -- --filter test_blocks_requests_exceeding_limit
docker compose exec app php bin/migrate.php
```
Copiar `.env.example` a `.env`. Usar las claves `DB_*` / `REDIS_*` / `RATE_LIMIT_*` de `.env.example` y `config/config.php` (en Docker, `DB_HOST=db` y `REDIS_HOST=redis`). `vendor/` está en `.gitignore`.

## Flujo de trabajo esperado (TDD)
1. Leer `RULES.md` y `MEMORY.md` antes de tocar nada.
2. Escribir o ajustar **primero** el test en la suite espejo: `tests/Unit` con mocks, `tests/Integration` con servicios reales y límites derivados de `$_ENV`.
3. Ejecutar ese test y confirmar que falla por la razón esperada.
4. Implementar el mínimo en la capa correcta (Controller → Service / RepositoryInterface → Repository).
5. Correr `composer fix` y luego `composer check`. Si hay tests saltados, **no** está verde: revisar PostgreSQL/Redis.
6. Registrar en `MEMORY.md` toda decisión arquitectónica o hito completado.

## Punteros
- **`RULES.md`** — normas duras de arquitectura, estilo, testing, guardrails y DoD.
- **`MEMORY.md`** — ADRs breves, snapshot del proyecto, backlog inmediato y mantenimiento.
- **`EGC_TOOLS.md`** — caja de herramientas global de EGC (skills, agentes y comandos slash) que se consume desde la instalación global y **no** se copia al repo.
- **`docs/CODEMAPS/INDEX.md`** — mapa de código derivado del estado real del repo.
