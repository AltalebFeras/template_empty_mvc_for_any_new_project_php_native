# Getting Started

## Prerequisites

| Requirement | Minimum Version | Notes |
|-------------|----------------|-------|
| PHP | 8.4+ | Argon2id requires libargon2. Check with `php -m` |
| Composer | 2.0+ | [getcomposer.org](https://getcomposer.org/) |
| MySQL | 8.0+ | Or PostgreSQL 16+ (set `DB_DRIVER=pgsql`) |
| cURL | Any | Required for Cloudflare Turnstile verification |

### Required PHP Extensions

```
pdo_mysql     # Database (or pdo_pgsql for PostgreSQL)
openssl       # AES-256-GCM encryption
mbstring      # UTF-8 string handling
curl          # Turnstile API calls
json          # JSON responses
session       # Session management
```

Verify:

```bash
php -m
```

---

## Installation

### 1. Install dependencies

```bash
composer install
```

Runtime: `vlucas/phpdotenv`, `phpmailer/phpmailer`, `monolog/monolog`.
Dev: `phpunit/phpunit`, `phpstan/phpstan`.

### 2. Configure the environment

```bash
cp .env.example .env
```

Set at minimum:

```env
APP_KEY=                 # 64 hex characters, see step 3
APP_ENV=development
APP_DEBUG=true
APP_URL=http://localhost:8080

DB_DRIVER=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=your_database_name
DB_USER=your_database_user
DB_PASS=your_database_password
```

### 3. Generate the encryption key

`APP_KEY` must be 64 hex characters (32 bytes):

```bash
php -r "echo bin2hex(random_bytes(32));"
```

Use a unique key per environment. Never commit `.env`.

### 4. Create the database

```sql
CREATE DATABASE your_database_name
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
```

### 5. Run migrations

```bash
php bin/migrate.php up        # or: composer migrate
php bin/migrate.php status    # or: composer migrate:status
```

This creates the core schema, including `users`, `roles`, and `rate_limits`. See [Database](09-database.md).

To load the schema directly, use `src/Migrations/DB_Empty_Tables.sql`.

### 6. Create an admin user (optional)

```bash
php bin/create_admin.php
```

### 7. Start the app

Development server:

```bash
php -S localhost:8080 -t public/
```

Open [http://localhost:8080](http://localhost:8080).

For production, point your web server's document root at `public/`. See [Shared Hosting Deployment](22-shared-hosting-deployment.md).

---

## Verify the Installation

```bash
composer test     # PHPUnit
composer stan     # PHPStan
```

---

## Project Structure

```
myproject/
├── bin/           CLI scripts (migrate, create_admin)
├── docs/          Documentation (you are here)
├── logs/          Application log files
├── public/        Web root (document root for your server)
├── src/           Application source code (App\ namespace)
├── storage/       Local storage
├── tests/         PHPUnit test suite
├── .env           Environment configuration (never commit)
├── .env.example   Environment template
└── composer.json  Dependencies, autoloading, scripts
```

See [Architecture](02-architecture.md) for the request lifecycle.

---

## Next Steps

1. [Architecture](02-architecture.md): how a request is handled
2. [Configuration](03-configuration.md): all settings
3. [Controllers](05-controllers.md) and [Database](09-database.md): build a feature
4. [Security](06-security.md): forms, passwords, headers
5. [Shared Hosting Deployment](22-shared-hosting-deployment.md): go live

For complex applications, use [Symfony](https://symfony.com/) instead of this template.
