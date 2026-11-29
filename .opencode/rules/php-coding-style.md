---
paths:
  - "**/*.php"
  - "**/composer.json"
---
# PHP Coding Style (adaptación local)

> Adaptación de la regla global `php/coding-style.md` para `anonymous-feedback`. Precedencia: este archivo y `RULES.md` sobre las reglas generales de EGC. Las skills globales se consumen desde EGC, no se copian al repo.

## Estándar oficial del proyecto
- Formato con **Laravel Pint**, preset `laravel` (`pint.json`) y `declare_strict_types`. No usar PHP-CS-Fixer ni PSR-12 como estándar alternativo.
- `declare(strict_types=1);` obligatorio apenas después de `<?php` en todo archivo PHP.
- Tipado estricto en propiedades, parámetros y retornos; análisis con **PHPStan nivel 6+** (`phpstan.neon`, `src/` y `tests/`).
- Comandos oficiales (siempre en Docker): `docker compose exec app composer fix`, `docker compose exec app composer lint`, `docker compose exec app composer stan`.

## Entorno
- Toda ejecución de PHP, Composer, PHPUnit, Pint o PHPStan va por `docker compose exec app ...`. No asumir PHP/Composer en el host.
- `vendor/` está en `.gitignore`: `docker compose exec app composer install` antes de cualquier verificación.
- Configuración desde `.env` (copia de `.env.example`); secretos nunca commiteados.

## Arquitectura aplicada
- Controllers delgados: transporte, validación, serialización y códigos HTTP. Reglas de negocio en Services; persistencia solo vía `FeedbackRepositoryInterface`.
- Prohibido en Controllers y Services: instanciar `Feedback`, usar `Capsule`, ejecutar SQL o usar `PDO`. Resolver dependencias en `config/container.php` (PHP-DI).
- Guardrail crítico: no modificar `public/index.php` ni crear/cablear `config/routes.php` salvo solicitud explícita en el prompt actual.

## Immutabilidad, imports y errores
- Preferir propiedades `readonly` y DTOs para payloads entre capas; arrays solo para mapas simples.
- `use` explícitos para clases, interfaces y traits. Evitar el namespace global salvo decisión explícita.
- Excepciones para estados excepcionales; no ocultar fallos devolviendo `false`/`null`.
- Convertir y validar el input HTTP antes de que llegue a la lógica de dominio.

## Referencias globales (no copiar)
- Skills: `laravel-patterns`, `backend-patterns`, `tdd-workflow`.
- Subagentes: `@code-architect`, `@code-reviewer`.
