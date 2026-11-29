---
paths:
  - "**/*.php"
  - "**/phpunit.xml"
  - "**/phpunit.xml.dist"
  - "**/composer.json"
---
# PHP Testing (local adaptation)

> Local adaptation of the global `php/testing.md` rule for `anonymous-feedback`. Precedence: this file and `RULES.md` over general EGC rules.

## Framework and execution
- PHPUnit 13 (`phpunit/phpunit`) with `Unit` and `Integration` suites declared in `phpunit.xml`. Pest is not configured: do not introduce it.
- Everything runs in Docker: `docker compose exec app composer test`, `docker compose exec app composer test -- --filter <name>`, `docker compose exec app composer test -- --testsuite Unit`.
- `phpunit.xml` uses `failOnWarning`, `failOnRisky`, strict output and `APP_ENV=testing`: no warnings, no risky tests, no accidental output.

## Organisation and parity
- `tests/Unit`: one independent mock per case (`createMock`) and `Tests\Support\FakeRedisClient`. No real PostgreSQL or Redis.
- `tests/Integration`: real PostgreSQL and Redis resolved from `config/container.php`. `IntegrationTestCase::requireService()` turns PostgreSQL (`PDOException`) failures into *skips*; it does not catch Predis connection failures. A skip is **not** green.
- Scenario parity for `201`, `422` and `429` between both suites.
- In integration tests, derive limits from `$_ENV` with the same guard as the controller (`isset`, `!== ''`, `max(1, ...)`). Never hardcode `10`/`600` as expectations.

## Coverage and DoD
- Coverage (if the driver is available): `docker compose exec app vendor/bin/phpunit --coverage-text`.
- DoD: `docker compose exec app composer check` (Pint `--test` → PHPStan → PHPUnit `--testdox`) passing 100%, with no skips.

## coexistence with global EGC
- Use `/tdd` and `@tdd-guide` for the RED → GREEN → REFACTOR cycle. The `tdd-workflow` and `laravel-tdd` skills are invoked from global EGC, not copied.
