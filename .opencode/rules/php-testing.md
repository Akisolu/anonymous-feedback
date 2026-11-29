---
paths:
  - "**/*.php"
  - "**/phpunit.xml"
  - "**/phpunit.xml.dist"
  - "**/composer.json"
---
# PHP Testing (adaptación local)

> Adaptación de la regla global `php/testing.md` para `anonymous-feedback`. Precedencia: este archivo y `RULES.md` sobre las reglas generales de EGC.

## Framework y ejecución
- PHPUnit 13 (`phpunit/phpunit`) con suites `Unit` e `Integration` declaradas en `phpunit.xml`. Pest no está configurado: no introducirlo.
- Todo se ejecuta en Docker: `docker compose exec app composer test`, `docker compose exec app composer test -- --filter <nombre>`, `docker compose exec app composer test -- --testsuite Unit`.
- `phpunit.xml` usa `failOnWarning`, `failOnRisky`, output estricto y `APP_ENV=testing`: sin warnings ni impresiones accidentales.

## Organización y paridad
- `tests/Unit`: mocks independientes por caso (`createMock`) y `Tests\Support\FakeRedisClient`. Sin PostgreSQL ni Redis reales.
- `tests/Integration`: PostgreSQL y Redis reales resueltos desde `config/container.php`. `IntegrationTestCase::requireService()` convierte fallos de conexión en *skip*: un skip **no** cuenta como verde.
- Paridad de escenarios `201`, `422` y `429` entre ambas suites.
- En integración, derivar los límites desde `$_ENV` con la misma guarda del controller (`isset`, `!== ''`, `max(1, ...)`). Nunca hardcodear `10`/`600` como expectativa.

## Cobertura y DoD
- Cobertura (si el driver está disponible): `docker compose exec app vendor/bin/phpunit --coverage-text`.
- DoD: `docker compose exec app composer check` (Pint `--test` → PHPStan → PHPUnit `--testdox`) al 100%, sin skips.

## Convivencia con EGC global
- Usar `/tdd` y `@tdd-guide` para el ciclo RED → GREEN → REFACTOR. Las skills `tdd-workflow` y `laravel-tdd` se invocan desde EGC global, no se copian.
