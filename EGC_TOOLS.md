# EGC_TOOLS.md — Caja de herramientas global (no copiada al repo)

Este proyecto importa **solo** las reglas PHP adaptadas en `.opencode/rules/*.md`. Todo lo demás se consume desde la instalación global de EGC en `C:\Users\comp\.config\opencode\`. No copies carpetas `agents/` ni `skills/` al repositorio.

## Skills globales relevantes (invocables por contexto)

| Skill | Cuándo usarla en `anonymous-feedback` |
| --- | --- |
| `laravel-patterns` | Patrones de la transición hacia Laravel sin abandonar PHP plano. |
| `laravel-tdd` | Tests de controller/servicios con el estilo Laravel, sobre PHPUnit. |
| `laravel-verification` | Checklist de verificación antes de cerrar un hito. |
| `laravel-security` | Validación de entrada, secretos y autenticación futura del Owner. |
| `postgres-patterns` | Cambios en `schema.sql`, trigger `feedback_state_change()`, índices y consultas. |
| `redis-patterns` | Claves de rate limiting, TTL y operaciones `INCR`/`EXPIRE`. |
| `docker-patterns` | Servicios `app`/`db`/`redis`, healthchecks y ejecución vía `docker compose exec`. |
| `hexagonal-architecture` | Revisar límites entre Controllers, Services y Repositories. |
| `api-design` | Contrato HTTP (`201`/`422`/`429`) y formas de respuesta JSON. |
| `backend-patterns` | Capas de servicio/repositorio y manejo de errores. |
| `tdd-workflow` | Ciclo RED → GREEN → REFACTOR con paridad Unit/Integration. |

## Subagentes globales (`@agente`)

| Agente | Cuándo invocarlo |
| --- | --- |
| `@code-architect` | Antes de diseñar una nueva feature o tocar la arquitectura de 3 capas. |
| `@planner` | Convertir el backlog en pasos concretos y ordenados. |
| `@tdd-guide` | Forzar test primero y cobertura en las dos suites. |
| `@code-reviewer` | Revisar calidad y regresiones tras modificar código, antes de commit. |
| `@security-reviewer` | Revisar input, rate limiting, secretos y mass-assignment. |
| `@database-reviewer` | Revisar `schema.sql`, trigger plpgsql, Eloquent y queries. |
| `@refactor-cleaner` | Eliminar código muerto o duplicados con tests en verde. |
| `@docs-lookup` | Documentación actualizada de Laravel/PHP/PHPUnit vía Context7. |

## Comandos slash globales (`/comando`)

| Comando | Cuándo usarlo |
| --- | --- |
| `/plan` | Planificar antes de diseñar o implementar. |
| `/tdd` | Implementar con ciclo test-first. |
| `/code-review` | Revisión de calidad del diff. |
| `/security` | Revisión de seguridad del cambio. |
| `/quality-gate` | Última comprobación de calidad antes de commit. |
| `/verify` | Verificación del flujo completo. |
| `/test-coverage` | Analizar cobertura de Unit + Integration. |
| `/checkpoint` | Guardar estado y avance al cerrar un hito. |
| `/learn` | Extraer patrones y lecciones de la sesión. |

## Flujo recomendado en este proyecto

1. `/plan` o `@code-architect` antes de diseñar; `@planner` si el trabajo es multi-paso.
2. `/tdd` con `@tdd-guide`: escribir/ajustar test en la suite espejo, luego implementar.
3. `@code-reviewer` + `/code-review`, después `/security` o `@security-reviewer`, y `/quality-gate`.
4. Ejecutar `docker compose exec app composer check` (DoD) y `/verify`.
5. `/checkpoint` al completar el hito y `/learn` para capitalizar lo aprendido.
6. `@database-reviewer` para cambios de esquema/trigger; `@docs-lookup` para APIs de Laravel/PHP.

## Precedencia y uso

- Las reglas locales `.opencode/rules/*.md`, `AGENTS.md`, `RULES.md` y `MEMORY.md` **tienen precedencia** sobre las reglas generales de EGC.
- Si una guía global entra en conflicto con el guardrail local (`public/index.php` y `config/routes.php` NO se cablean sin petición explícita), gana la regla local.
- Los skills se activan por contexto, los agentes con `@` y los comandos con `/`; ninguno se duplica en este repositorio.
