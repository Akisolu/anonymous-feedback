---
paths:
  - "**/*.php"
  - "**/composer.json"
---
# PHP Patterns (local adaptation)

> Local adaptation of the global `php/patterns.md` rule for `anonymous-feedback`. Precedence: this file and `RULES.md` over general EGC rules.

## Layers and responsibilities
- Flow: `HTTP Request → FeedbackController → RateLimiter + FeedbackRepositoryInterface → FeedbackRepository → PostgreSQL / Redis`.
- Controllers: transport only (validation, serialisation, HTTP status codes). Business rules in Services; data access behind `FeedbackRepositoryInterface`.
- Forbidden in Controllers and Services: `new Feedback`, `Capsule`, SQL or `PDO`. The global Eloquent bootstrap lives in the repository factory inside `config/container.php`.

## Dependency injection
- All production dependency resolution is centralised in `config/container.php` (PHP-DI). No service locator in controllers and no redundant calls such as `$c->get(Capsule::class)` outside the repository factory.
- Depend on interfaces or narrow contracts, not framework globals. Pass collaborators through constructors so services are testable without HTTP.
- `FeedbackController` receives `FeedbackRepositoryInterface` and `RateLimiter`; limits are resolved in the constructor from `$_ENV` with an empty-string guard and a `max(1, ...)` floor.

## DTOs, value objects and boundaries
- Prefer DTOs/value objects for complex payloads; today the repository returns a documented `array<string, mixed>`—do not add a new layer unless needed.
- Isolate Eloquent models from domain decisions and wrap third-party SDKs (Predis) behind your own contracts.

## HTTP entrypoint guardrail
- `public/index.php` and `config/routes.php` must NOT be modified or wired until explicitly requested. `nikic/fast-route` is installed but unused.

## Global references (do not copy)
- Skills: `api-design`, `laravel-patterns`, `hexagonal-architecture`.
- Subagent: `@code-architect`.
