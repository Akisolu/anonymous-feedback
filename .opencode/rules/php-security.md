---
paths:
  - "**/*.php"
  - "**/composer.json"
  - "**/composer.lock"
---
# PHP Security (local adaptation)

> Local adaptation of the global `php/security.md` rule for `anonymous-feedback`. Precedence: this file and `RULES.md` over general EGC rules.

## Input and output
- Validate the JSON body at the HTTP boundary: `FeedbackController::store()` requires `message` to be a string, non-empty and at most 1000 characters before persisting (422).
- Do not trust query params, cookies or headers. The client IP is only used as a rate-limit key, never as persisted identity data.
- Responses are JSON (`JsonResponse`); do not render raw HTML.

## Database safety
- Dynamic queries only with prepared statements (PDO/Eloquent). Never build SQL by concatenation in controllers or services.
- Eloquent: keep `$fillable` restricted in `Feedback` (`message`, `state_id`) and do not allow mass assignment of `feedback_id`/`state` without validation.
- Forbidden to access `Capsule`/`PDO` from Controllers or Services: everything goes through `FeedbackRepositoryInterface` resolved in `config/container.php`.

## Secrets and dependencies
- Configuration is loaded from `.env` via Dotenv `safeLoad()` in `config/config.php`; never commit `.env`. If `.env` is missing it silently falls back to default `myapp` database credentials, so never rely on those defaults in production and fail closed instead.
- Dependency audit in Docker: `docker compose exec app composer audit`.
- Versions are pinned by `composer.json`/`composer.lock`; review maintainers before adding packages.

## Auth, session and guardrail
- For the future Owner: `password_hash()` / `password_verify()`, regenerate the session ID after login and enforce CSRF on state-changing requests (not implemented today).
- Do not modify `public/index.php` or wire `config/routes.php` without an explicit request: any change there alters the exposed HTTP surface.

## Global references (do not copy)
- Skills: `laravel-security`, `postgres-patterns`, `redis-patterns`.
- Subagent: `@security-reviewer`.
