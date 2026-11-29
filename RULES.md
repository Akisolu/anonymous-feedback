# RULES.md — Reglas duras y no negociables

Solo normas. Los comandos están en `AGENTS.md`; el porqué de las decisiones, en `MEMORY.md`.

## Arquitectura
- Flujo obligatorio: `HTTP Request → Controller → Service (RateLimiter) + FeedbackRepositoryInterface → FeedbackRepository → PostgreSQL / Redis`.
- **Prohibido** en `Controllers` y `Services`: instanciar `Feedback` (Eloquent), usar `Capsule`, ejecutar SQL o usar `PDO` directamente. Todo acceso a persistencia pasa por `FeedbackRepositoryInterface`.
- **Prohibido** resolver dependencias de producción fuera de `config/container.php`. En particular, no llamar `$c->get(Capsule::class)` desde controladores ni fábricas de controladores: el bootstrap global de Eloquent vive únicamente en la fábrica de `FeedbackRepositoryInterface`.
- Namespaces PSR-4 exactos: `Akisolu\AnonymousFeedback\` → `src/`, `Tests\` → `tests/`.

## Código y estilo (estándar Laravel)
- `declare(strict_types=1);` obligatorio apenas después de `<?php` en todo archivo PHP.
- Tipado estricto en propiedades, parámetros y retornos. Código limpio para **PHPStan nivel 6+** (`phpstan.neon` analiza `src/` y `tests/`); corregir con phpdoc/anotaciones, sin alterar la lógica de negocio.
- Formateo exclusivamente con **Laravel Pint** (`pint.json`, preset `laravel` + `declare_strict_types`). No formatear a mano.

## Testing
- Mantener paridad de escenarios entre `tests/Unit` y `tests/Integration` (creación 201, validación 422, límite 429).
- Unitarias: un mock independiente por caso (`createMock`) y `Tests\Support\FakeRedisClient`. Sin PostgreSQL ni Redis reales.
- Integración: servicios reales. Derivar los límites desde `$_ENV` con la misma guarda del controller (`isset`, `!== ''`, `max(1, ...)`); **nunca hardcodear** `10` / `600` como expectativa.
- `phpunit.xml` tiene `failOnWarning`, `failOnRisky` y output estricto: sin warnings, sin tests riesgosos, sin impresiones accidentales.

## Guardrails (alcance)
- **NO modificar `public/index.php`** ni **crear o cablear `config/routes.php`** salvo que el prompt actual lo solicite explícitamente. Hoy ambos están intencionalmente desconectados del `FeedbackController`; `nikic/fast-route` está instalado pero sin usar.
- No sustituir PostgreSQL por SQLite/MySQL en tests: `schema.sql` usa SERIAL, `ON CONFLICT DO NOTHING` y el trigger plpgsql `feedback_state_change()`.
- No cambiar `schema.sql` ni la semántica del trigger sin una decisión registrada en `MEMORY.md`.

## Definition of Done
- Ningún cambio está terminado sin `docker compose exec app composer check` al 100% verde, en este orden: `@lint` (Pint `--test`) → `@stan` (PHPStan) → `@test` (PHPUnit `--testdox`).
- Un test marcado como *skipped* **no** cuenta como verde: verificar que `db` y `redis` estén *healthy* antes de dar por cerrada la tarea.
