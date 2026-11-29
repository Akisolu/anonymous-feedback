---
paths:
  - "**/*.php"
  - "**/composer.json"
---
# PHP Patterns (adaptación local)

> Adaptación de la regla global `php/patterns.md` para `anonymous-feedback`. Precedencia: este archivo y `RULES.md` sobre las reglas generales de EGC.

## Capas y responsabilidades
- Flujo: `HTTP Request → FeedbackController → RateLimiter + FeedbackRepositoryInterface → FeedbackRepository → PostgreSQL / Redis`.
- Controllers: solo transporte (validación, serialización, códigos HTTP). Reglas de negocio en Services; acceso a datos detrás de `FeedbackRepositoryInterface`.
- Prohibido en Controllers y Services: `new Feedback`, `Capsule`, SQL o `PDO`. El bootstrap global de Eloquent vive en la fábrica del repositorio dentro de `config/container.php`.

## Dependency Injection
- Toda resolución de producción se centraliza en `config/container.php` (PHP-DI). No service-locator en controladores ni llamadas redundantes como `$c->get(Capsule::class)` fuera de la fábrica del repositorio.
- Depender de interfaces o contratos estrechos, no de globals del framework. Colaboradores por constructor para testear sin HTTP.
- `FeedbackController` recibe `FeedbackRepositoryInterface` y `RateLimiter`; los límites se resuelven en el constructor desde `$_ENV` con validación de cadena vacía y piso `max(1, ...)`.

## DTOs, value objects y límites
- Preferir DTOs/objetos de valor para payloads complejos; hoy el repositorio devuelve `array<string, mixed>` documentado, sin convertirlo en nueva capa salvo necesidad real.
- Aislar modelos Eloquent de decisiones de dominio y envolver SDKs de terceros (Predis) detrás de contratos propios.

## Guardrail de entrada HTTP
- `public/index.php` y `config/routes.php` NO se modifican ni se cablean hasta que se pida explícitamente. `nikic/fast-route` está instalado pero sin usar.

## Referencias globales (no copiar)
- Skills: `api-design`, `laravel-patterns`, `hexagonal-architecture`.
- Subagente: `@code-architect`.
