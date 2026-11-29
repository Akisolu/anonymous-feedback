---
paths:
  - "**/*.php"
  - "**/composer.json"
  - "**/composer.lock"
---
# PHP Security (adaptación local)

> Adaptación de la regla global `php/security.md` para `anonymous-feedback`. Precedencia: este archivo y `RULES.md` sobre las reglas generales de EGC.

## Input y output
- Validar el cuerpo JSON en el límite HTTP: `FeedbackController::store()` exige `message` string, no vacío y ≤ 1000 caracteres antes de persistir (422).
- No confiar en query params, cookies ni headers. La IP del cliente solo se usa como clave de rate limiting, nunca como dato de identidad persistida.
- Las respuestas son JSON (`JsonResponse`); no renderizar HTML crudo.

## Seguridad de base de datos
- Consultas dinámicas solo con sentencias preparadas (PDO/Eloquent). No concatenar SQL en controladores ni servicios.
- Eloquent: mantener `$fillable` restringido en `Feedback` (`message`, `state_id`) y no permitir mass-assignment de `feedback_id`/`state` sin validación.
- Prohibido acceder a `Capsule`/`PDO` desde Controllers o Services: todo pasa por `FeedbackRepositoryInterface` resuelto en `config/container.php`.

## Secretos y dependencias
- Configuración y secretos desde `.env` (loader `Dotenv::safeLoad()` en `config/config.php`); nunca commitear `.env`.
- Auditoría de dependencias en Docker: `docker compose exec app composer audit`.
- Versiones fijadas por `composer.json`/`composer.lock`; revisar mantenedores antes de agregar paquetes.

## Autenticación, sesión y guardrail
- Para el futuro Owner: `password_hash()` / `password_verify()`, regenerar ID de sesión tras login y CSRF en requests que muten estado (hoy no implementado).
- No modificar `public/index.php` ni cablear `config/routes.php` sin solicitud explícita: cualquier cambio ahí altera la superficie HTTP expuesta.

## Referencias globales (no copiar)
- Skills: `laravel-security`, `postgres-patterns`, `redis-patterns`.
- Subagente: `@security-reviewer`.
