# Sistema de Feedback Anónimo

API para enviar y almacenar comentarios anónimos. Está construida con **PHP nativo** en una estructura por capas, usa **PostgreSQL** para persistencia y auditoría, y usa **Redis** para aplicar límites de frecuencia de envío. El panel de gestión está aún en fase de diseño (ver `docs/`).

## 🚀 Descripción

El proyecto permite a cualquier usuario no autenticado enviar feedback de forma anónima mediante `POST /api/feedbacks`. Están implementados la validación, la persistencia en PostgreSQL con trigger de auditoría y el límite de frecuencia en Redis. El panel del administrador (`Owner`) descrito en `docs/` es un **diseño objetivo, aún no implementado**.

> [!NOTE]
> 🚧 **Trabajo en progreso**  
> La capa de dominio (controller, service, repositorio, modelo Eloquent), el contenedor PHP-DI y las herramientas de calidad ya están listas. La capa HTTP sigue siendo un prototipo: `public/index.php` usa `if` e inserción PDO directa y **no** está cableado a `FeedbackController`. `FastRoute` está instalado pero sin usar; `config/routes.php` no existe.

## 🧩 Tecnologías utilizadas

- PHP 8.4 (imagen Docker `php:8.4-cli-alpine`)
- PostgreSQL 16 (`postgres:16-alpine` en Docker Compose)
- Redis (`redis:alpine` en Docker Compose)
- Composer, PHPUnit 13
- PHP-DI, Symfony HttpFoundation, Eloquent (`illuminate/database`), Predis, `vlucas/phpdotenv`
- FastRoute — instalado pero **sin cablear**

## 🧾 Detalles del comportamiento

- Los envíos de feedback son anónimos y no requieren autenticación.
- `FeedbackController::store()` responde `422` si `message` falta, está vacío o supera 1000 caracteres; `429` si se supera el límite; `201` si se crea.
- Los cambios de estado se auditan en `feedback_records` mediante el trigger `feedback_state_change()` (trigger presente; flujo de administración pendiente).
- Redis aplica un límite configurable por IP de cliente con claves `feedback_rate_limit:<ip>` (por defecto 10 peticiones / 600 s). La IP solo vive en la clave temporal de Redis; **no** se persiste en PostgreSQL.
- El hash ciego `SHA-256(IP + sal_diaria)` de `docs/REQUIREMENTS.md` es una regla objetivo, no el comportamiento actual.

## 🛠 Requisitos previos

Con Docker solo se necesitan Docker y Docker Compose. Para una instalación local (sin Docker):

- PHP 8.4 con extensiones: `pdo_pgsql`, `mbstring`, `json`, `xml`
- Composer `>= 2.0`
- PostgreSQL 15+ (16 en Docker), Redis Server
- `php-cli`, `php-xml`, `php-mbstring`, `php-pgsql`, `php-curl`
- `unzip`, `curl`, `redis-server`

## 📦 Dependencias del proyecto

- `PHP-DI` — resolución de dependencias de producción en `config/container.php`.
- `Symfony HttpFoundation` — `Request` / `JsonResponse` en `FeedbackController`.
- `illuminate/database` (Eloquent), `predis/predis`, `vlucas/phpdotenv` — persistencia, Redis y carga de entorno.
- `nikic/fast-route` — instalado pero sin usar (ver ADR-4 en `MEMORY.md`).
- `phpunit/phpunit` — hoy es la única dependencia de `require-dev`; Pint y PHPStan están configurados pero hay que instalarlos explícitamente.

## 🧭 Qué hace cada tecnología en este proyecto

- **PHP**: valida el payload JSON y devuelve respuestas JSON con Symfony HttpFoundation.
- **PostgreSQL**: almacena usuarios, estados, feedbacks y auditoría; `feedback_state_change()` escribe en `feedback_records` cuando cambia `state_id`.
- **Redis**: contador temporal con TTL (`INCR`/`EXPIRE`) para el rate limiting; solo la clave transitoria contiene la IP del cliente.

## 📁 Estructura del proyecto

- `src/Controllers/` — `FeedbackController` (transporte: rate limit, validación, respuestas JSON).
- `src/Services/` — `RateLimiter` (`INCR`/`EXPIRE` sobre Redis).
- `src/Repositories/` — `FeedbackRepositoryInterface` + `FeedbackRepository` (Eloquent).
- `src/Models/` — `Feedback` (`feedbacks`, PK `feedback_id`, sin timestamps).
- `config/` — `config.php` (Dotenv) y `container.php` (PHP-DI); `config/routes.php` no existe.
- `public/index.php` — prototipo con `if` (`GET /ping`, `POST /api/feedbacks`) e inserción PDO directa; no cableado al controller.
- `bin/migrate.php` + `schema.sql` — replay del esquema en transacción; `seed.sql` es solo un placeholder.
- `tests/Unit/`, `tests/Integration/`, `tests/Support/` — suites PHPUnit y `FakeRedisClient` en memoria.
- `docs/` — especificaciones; `docs/CODEMAPS/INDEX.md` — mapa de código.
- `scripts/` — scripts locales para PostgreSQL y Redis.
- `.env.example`, `composer.json`, `composer.lock` — plantilla de entorno y dependencias fijadas.

## ⚙️ Configuración del entorno

Copia `.env.example` a `.env` (Docker Compose requiere este archivo). Las claves reales son `APP_*`, `DB_*`, `REDIS_*` y `RATE_LIMIT_*`, leídas por `config/config.php`:

```env
DB_DRIVER=pgsql
DB_HOST=db          # "db" dentro de Docker, "localhost" en instalación local
DB_PORT=5432
DB_DATABASE=feedback
DB_USERNAME=...
DB_PASSWORD=...
REDIS_HOST=redis    # "redis" dentro de Docker, "localhost" en instalación local
REDIS_PORT=6379
RATE_LIMIT_MAX_REQUESTS=10
RATE_LIMIT_DECAY=600
RATE_LIMIT_SALT=replace-with-a-secret
```

Las antiguas claves `DATABASE_NAME` / `DATABASE_USER` / `DATABASE_PASSWORD` son obsoletas.

## 🚀 Inicio rápido: elige tu tipo de instalación

Hay dos formas soportadas de ejecutar este proyecto. Elige solo una según cómo quieras levantar el entorno.

- Si usas Docker, los contenedores se encargan de PostgreSQL y Redis por ti.
- Si no usas Docker, debes instalar y ejecutar PostgreSQL y Redis localmente en tu máquina.

> [!IMPORTANT]
> Docker y la instalación local no están pensados para mezclarse en la misma sesión. Si ya has levantado los servicios con Docker, no ejecutes `scripts/database.sh` ni `scripts/redis.sh` en tu máquina a menos que quieras un entorno local adicional y separado.

## 🧪 Opción A: Instalación con Docker (Recomendada)

Usa esta opción si quieres una configuración rápida y no quieres preparar PostgreSQL y Redis manualmente.

1. Instala Docker y Docker Compose (Composer corre dentro del contenedor `app`).

2. Construye y levanta los contenedores:

```bash
docker compose up -d --build
docker compose exec app composer install
```

3. Quality gate (DoD): Pint (`--test`), PHPStan y PHPUnit. Pint y PHPStan están configurados pero no declarados en `require-dev`, así que instálalos una vez:

```bash
docker compose exec app composer require --dev laravel/pint phpstan/phpstan
docker compose exec app composer check
```

4. Usa la API: `GET http://localhost:8000/ping` y `POST http://localhost:8000/api/feedbacks` con `{"message":"..."}` (entrada prototipo). Dentro del contenedor: `docker compose exec db psql -U <DB_USERNAME> -d <DB_DATABASE>`. Un test de integración saltado **no** cuenta como verde: verifica que `db` y `redis` estén *healthy*.

Docker aplica `schema.sql` y `seed.sql` automáticamente al crear el volumen; no ejecutes `bin/migrate.php` contra el servicio `db` ya inicializado porque el script no es idempotente. Para una base externa realmente vacía: `docker compose exec app php bin/migrate.php`. `seed.sql` es solo un placeholder; Docker lo monta en la inicialización.

### Notas específicas de Docker

- PostgreSQL y Redis son gestionados por sus contenedores; los scripts de `scripts/` son solo para instalación local.
- El proyecto debe configurarse con los puertos expuestos por Docker, no con una instalación local del equipo.
- Mantén los valores de `.env` alineados con la configuración del contenedor (`DB_HOST=db`, `REDIS_HOST=redis`).

## 🧪 Opción B: Instalación local (sin Docker)

Usa esta opción si quieres ejecutar los servicios directamente en tu máquina.

1. Instala las dependencias del sistema (el script `scripts/setup.sh` instala paquetes comunes en Debian/Ubuntu):

```bash
bash scripts/setup.sh
```

2. Instala las dependencias de PHP con Composer:

```bash
composer install
```

3. Inicia PostgreSQL:

```bash
bash scripts/database.sh --start
```

4. Inicia Redis:

```bash
bash scripts/redis.sh --start
```

5. Ejecuta tu servidor PHP o el servidor de desarrollo local según la configuración de la aplicación.

### Notas de la instalación local

- Esta opción asume que PostgreSQL y Redis están instalados y funcionando en tu máquina host.
- Debes administrarlos manualmente con los scripts dentro de `scripts/`.
- Esta es la opción correcta si no estás usando contenedores Docker para la base de datos ni la caché.

## 🗄️ Guía de configuración de PostgreSQL (solo para instalación local)

Esta sección no es necesaria si usas Docker, porque la base de datos se crea en el servicio de Docker.

### 1. Crear base de datos y usuario

Accede a PostgreSQL como superusuario:

```bash
sudo -u postgres psql
```

Crea la base de datos y el usuario de la aplicación:

```sql
CREATE DATABASE <database-name>;
CREATE USER <database_user> WITH PASSWORD 'secure_password_here';
```

### 2. Conceder permisos

Conéctate a la base de datos recién creada:

```sql
\c <database_name>
```

Otorga los permisos del esquema necesarios y los privilegios predeterminados:

```sql
-- Conceder permisos para la creación y el uso del esquema (requerido para PostgreSQL 15+)
GRANT ALL ON SCHEMA public TO <database_user>;
GRANT CONNECT ON DATABASE <database_name> TO <database_user>;
GRANT USAGE, CREATE ON SCHEMA public TO <database_user>;

-- Conceder privilegios DML sobre objetos existentes
GRANT SELECT, INSERT, UPDATE, DELETE ON ALL TABLES IN SCHEMA public TO <database_user>;
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO <database_user>;

-- Establecer privilegios predeterminados para tablas y secuencias futuras
ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT SELECT, INSERT, UPDATE, DELETE ON TABLES TO <database_user>;
ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT USAGE, SELECT ON SEQUENCES TO <database_user>;
```

*(Alternativa opcional: `ALTER SCHEMA public OWNER TO <database_user>;`)*

### 3. Aplicar esquema y datos iniciales

Ejecuta las migraciones de la base de datos y los archivos de inicialización usando el enlace TCP (`-h 127.0.0.1`) para forzar autenticación por contraseña:

```bash
psql -h 127.0.0.1 -U <database_user> -d <database_name> -f schema.sql
psql -h 127.0.0.1 -U <database_user> -d <database_name> -f seed.sql
```

## 🔥 Configuración de Redis

Este proyecto usa Redis para controlar la frecuencia de envíos de mensajes. El script `scripts/redis.sh` permite iniciar, detener y comprobar el servicio.

### Si usas Docker

Redis ya se levanta con el entorno de Docker. Normalmente no necesitas ejecutar comandos de Redis en tu máquina host.

### Si no usas Docker

Inicia Redis:

```bash
bash scripts/redis.sh --start
```

Comprueba el estado:

```bash
bash scripts/redis.sh --status
```

Accede a la consola de Redis:

```bash
bash scripts/redis.sh --cli
```

## 📌 Notas

- Asegúrate de que `.env` contenga los valores correctos antes de iniciar la aplicación.
- El trigger de auditoría `feedback_state_change()` registra cambios de estado en `feedback_records`.
- El sistema está diseñado para preservar el anonimato y no guardar datos de identidad vinculados a los mensajes.
- Si usas Docker, normalmente no necesitas iniciar manualmente los servicios locales de base de datos ni caché.
- Si no usas Docker, debes iniciar PostgreSQL y Redis localmente antes de arrancar la aplicación.
