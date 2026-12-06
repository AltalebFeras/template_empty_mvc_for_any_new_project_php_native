# Empty MVC Template (Native PHP)

A small, secure, dependency-light MVC template for plain PHP applications.
For complex projects, use Symfony instead.

## Features

- Attribute routing with `#[Route]` on controller methods (discovered by Reflection)
- PDO singleton with strict error mode and a simple `AbstractRepository`
- Migrations (`up` / `down` / `status`) tracked in `_migrations`
- Session login with Argon2id password hashing and transparent rehash
- CSRF tokens, security headers (CSP, HSTS, frame, referrer), rate limiting (database-backed)
- Role check (`currentRole()` / `hasAnyRole()`) and optional Cloudflare Turnstile
- AES-256-GCM encryption helper
- Structured logging (Monolog), SMTP mail (PHPMailer), input validation

## Requirements

| Requirement | Version |
|-------------|---------|
| PHP | >= 8.4 |
| Composer | >= 2.0 |
| MySQL / MariaDB | 8.0+ / 10.6+ |

Required extensions: `pdo_mysql`, `openssl`, `mbstring`, `curl`, `json`, `session`, `fileinfo`.

## Installation

```bash
composer install
cp .env.example .env        # then set DB_*, APP_KEY, and mail settings
php bin/migrate.php up
php bin/create_admin.php    # optional: create an admin user
```

Point the web server document root at `public/`.

## Commands

```bash
composer test               # PHPUnit
composer stan               # PHPStan
php bin/migrate.php up      # apply migrations
php bin/migrate.php down    # roll back the last migration
php bin/migrate.php status  # list migration state
```

## Request Flow

1. `public/index.php` loads `src/init.php` (config, error handling, session, security headers).
2. `src/Services/router.php` finds the matching `#[Route]` method.
3. CSRF is validated on unsafe methods.
4. If `authRequired: true`, the user must be logged in.
5. If `roles: [...]` is set, the current role must be listed.
6. The controller method runs and renders a view or returns JSON.

```php
#[Route('/profile', authRequired: true)]
#[Route('/admin', authRequired: true, roles: ['admin'])]
#[Route('/api/users', methods: ['POST'], authRequired: true, roles: ['admin', 'editor'])]
```

## Authorization

Roles are stored on the user (`users.role_id` → `roles`). `App\Services\Authorization` provides:

```php
use App\Services\Authorization;

Authorization::currentRole();                 // e.g. 'admin' or null
Authorization::hasAnyRole(['admin', 'editor']);
```

The role comparison is an exact match. There is no role hierarchy and no per-permission table.

## Security Notes

- Set `APP_DEBUG=false` in production.
- Client IP comes from `REMOTE_ADDR`. Behind a reverse proxy, make the proxy set `REMOTE_ADDR` (for example with `mod_remoteip` or nginx `realip`). `X-Forwarded-For` is ignored on purpose.
- Rotate `APP_KEY`, database passwords, and Turnstile keys if they were ever committed or shared.
- Password hashing uses Argon2id with OWASP minimum parameters (19 MiB, 2 iterations, 1 lane). Existing hashes are upgraded on the next successful login.

See [docs/README.md](docs/README.md) for detailed documentation.

## Project Structure

```
bin/            CLI: migrate.php, create_admin.php
public/         Web root (index.php, assets, .htaccess)
src/
  Controllers/  HomeController, UserController, HealthController, FileController
  Entities/     User
  Repositories/ UserRepository
  Abstracts/    AbstractController, AbstractRepository
  Middleware/   SecurityHeaders, RateLimiter, RequestLogger, ThreatLogger
  Migrations/   Migration files and SQL dumps
  Services/     Router, Route, Authorization, Csrf, Database, Config, Mail, ...
  Views/        PHP templates
tests/          PHPUnit tests
docs/           Documentation
```
