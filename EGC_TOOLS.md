# EGC_TOOLS.md — Global toolbox (not copied into the repo)

Local instructions are `AGENTS.md`, `RULES.md`, `MEMORY.md`, `EGC_TOOLS.md` and `.opencode/rules/*.md` (see `opencode.json`). The global EGC installation at `~/.config/opencode/` (Windows: `%APPDATA%\opencode\`) supplies the skills, agents and slash commands listed below; those are **not** copied into this repository. Do not copy `agents/` or `skills/` folders here.

## Relevant global skills (invoked by context)

| Skill | When to use it in `anonymous-feedback` |
| --- | --- |
| `laravel-patterns` | Patterns for the progressive transition to Laravel without leaving plain PHP. |
| `laravel-tdd` | Laravel-style controller/service tests on top of PHPUnit. |
| `laravel-verification` | Verification checklist before closing a milestone. |
| `laravel-security` | Input validation, secrets and future Owner authentication. |
| `postgres-patterns` | Changes to `schema.sql`, the `feedback_state_change()` trigger, indexes and queries. |
| `redis-patterns` | Rate-limit keys, TTL and `INCR`/`EXPIRE` operations. |
| `docker-patterns` | `app`/`db`/`redis` services, healthchecks and `docker compose exec` execution. |
| `hexagonal-architecture` | Review boundaries between Controllers, Services and Repositories. |
| `api-design` | HTTP contract (`201`/`422`/`429`) and JSON response shapes. |
| `backend-patterns` | Service/repository layering and error handling. |
| `tdd-workflow` | RED → GREEN → REFACTOR cycle with Unit/Integration parity. |

## Useful global subagents (`@agent`)

| Agent | When to invoke it |
| --- | --- |
| `@code-architect` | Before designing a new feature or changing the 3-layer architecture. |
| `@planner` | Turn the backlog into concrete, ordered steps. |
| `@tdd-guide` | Enforce tests first and coverage in both suites. |
| `@code-reviewer` | Review quality and regressions after changing code, before commit. |
| `@security-reviewer` | Review input, rate limiting, secrets and mass assignment. |
| `@database-reviewer` | Review `schema.sql`, the plpgsql trigger, Eloquent and queries. |
| `@refactor-cleaner` | Remove dead code or duplicates with tests green. |
| `@docs-lookup` | Up-to-date Laravel/PHP/PHPUnit documentation via Context7. |

## Useful global slash commands (`/command`)

| Command | When to use it |
| --- | --- |
| `/plan` | Plan before designing or implementing. |
| `/tdd` | Implement with a test-first cycle. |
| `/code-review` | Quality review of the diff. |
| `/security` | Security review of the change. |
| `/quality-gate` | Final quality check before commit. |
| `/verify` | Verify the full workflow. |
| `/test-coverage` | Analyse Unit + Integration coverage. |
| `/checkpoint` | Save state and progress when closing a milestone. |
| `/learn` | Extract patterns and lessons from the session. |

## Recommended flow in this project

1. `/plan` or `@code-architect` before designing; `@planner` if the work is multi-step.
2. `/tdd` with `@tdd-guide`: write/adjust the test in the matching suite, then implement.
3. `@code-reviewer` + `/code-review`, then `/security` or `@security-reviewer`, then `/quality-gate`.
4. Run `docker compose exec app composer check` (DoD) and `/verify`.
5. `/checkpoint` when the milestone is complete and `/learn` to capture what was learned.
6. `@database-reviewer` for schema/trigger changes; `@docs-lookup` for Laravel/PHP APIs.

## Precedence and usage

- Local rules in `.opencode/rules/*.md`, `AGENTS.md`, `RULES.md` and `MEMORY.md` **take precedence** over general EGC rules.
- If a global guide conflicts with the local guardrail (`public/index.php` and `config/routes.php` must not be wired without an explicit request), the local rule wins.
- Skills are activated by context, agents with `@` and commands with `/`; none of them are duplicated in this repository.
