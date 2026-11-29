# MEMORY.md — Bitácora de decisiones, contexto vivo y deuda intencional

Snapshot: 2026-11-29. Registro de decisiones ya tomadas para no repetirlas. Las reglas van en `RULES.md`; los comandos, en `AGENTS.md`.

## Decisiones de diseño (ADRs breves)

**ADR-1 — Blindaje de `$_ENV` y piso `max(1, ...)` en `FeedbackController`.**
El constructor valida `isset($_ENV[...]) && $_ENV[...] !== ''` antes de castear, usa defaults `10`/`600` y aplica `max(1, ...)` tanto al valor de entorno como al parámetro inyectado. Motivo: `(int) ''` es `0`, lo que produciría un `429` inmediato (`tooManyAttempts(..., 0)`) y un TTL `0` en Redis (`EXPIRE` con 0 borra la clave). Ver `src/Controllers/FeedbackController.php`.

**ADR-2 — Límites dinámicos en el test de integración del controller.**
`tests/Integration/FeedbackControllerTest.php` calcula `$maxRequests` desde `$_ENV` con la misma guarda y el mismo piso en lugar de usar una constante fija. Motivo: si cambia la configuración, el escenario 429 debe seguir siendo válido y debe reflejar el mismo contrato que la suite unitaria.

**ADR-3 — Capsule fuera de la fábrica de `FeedbackController`.**
Se eliminó `$c->get(Capsule::class)` de la fábrica del controller en `config/container.php`. El controller solo necesita `FeedbackRepositoryInterface` y `RateLimiter`. El `setAsGlobal()` / `bootEloquent()` permanece en la fábrica de `FeedbackRepositoryInterface`, porque los modelos Eloquent dependen de esa conexión global. Motivo: reducir acoplamiento y dejar el bootstrap en la capa que lo necesita.

**ADR-4 — Entrada HTTP deliberadamente sin cablear.**
`public/index.php` conserva su routing `if` e inserción PDO directa; `config/routes.php` no existe todavía, aunque `nikic/fast-route` esté instalado. Motivo: estabilizar dominio, DI y herramientas de calidad antes de exponer la capa HTTP. Solo se cambiará con solicitud explícita.

## Estado actual (snapshot)
- **Terminado y probado:** `FeedbackController` (201/422/429), `RateLimiter`, `FeedbackRepositoryInterface` + `FeedbackRepository`, modelo `Feedback`, contenedor PHP-DI en `config/container.php`, trigger de auditoría en `schema.sql`.
- **DX configurada:** `pint.json` (preset `laravel` + `declare_strict_types`), `phpstan.neon` (nivel 6, `src/` y `tests/`) y scripts `composer lint|fix|stan|test|check`. Nota: `require-dev` hoy solo declara `phpunit/phpunit`; instalar `laravel/pint` y `phpstan/phpstan` con `composer require --dev` antes de ejecutar `composer check`.
- **Pendiente de cablear:** `public/index.php` y `config/routes.php` respecto de `FastRoute` + PHP-DI.

## Backlog inmediato
1. Crear `config/routes.php` con `FastRoute` y despachar desde `public/index.php` usando el contenedor PHP-DI (solo bajo petición explícita).
2. Pruebas E2E vía HTTP de los escenarios `201`, `422` y `429`.
3. Iteraciones hacia patrones Laravel: Form Requests / validadores dedicados, manejo centralizado de excepciones HTTP y middlewares.

## Mantenimiento
Actualizar este archivo cada vez que se tome una decisión arquitectónica relevante o se complete un hito del backlog. No duplicar aquí reglas (van en `RULES.md`) ni comandos (van en `AGENTS.md`).
