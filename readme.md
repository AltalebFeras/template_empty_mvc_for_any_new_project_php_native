# Empty MVC Template (Native PHP)

[Hands-on guide: local setup, pages, database, CSS, JavaScript and production](docs/00-app-from-a-to-z.md)

A small, secure, dependency-light MVC template for plain PHP applications.
For complex projects, use Symfony instead.

## Features

- Symfony-style PHP route attributes on controller actions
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

[Local / production](docs/01-getting-started.md) | [Configuration](docs/03-configuration.md) | [AI agents](AGENTS.md)

```bash
composer install
php bin/install.php local
# Edit config.local.php (URL, MySQL, SMTP, Turnstile)
php bin/install.php local --finish
php bin/create_admin.php admin@example.org
php -S localhost:8000 -t public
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
2. The router discovers #[Route] attributes and matches the path and HTTP method.
3. CSRF is validated on unsafe methods.
4. If `'login'`, the user must be logged in.
5. If `['admin', 'editor']` is set, the current role must be listed.
6. The controller method runs and renders a view or returns JSON.

```php
#[Route('/dashboard', methods: ['GET'], access: 'login')]
public function index(): void { /* ... */ }

#[Route('/dashboard/admin', methods: ['GET'], access: 'admin')]
public function admin(): void { /* ... */ }
```

Both `GET /ready` and `GET /health` are public database checks. Monitor the HTTP code (200 or 503), not just the JSON `status` field. See [probe responses](docs/05-controllers.md#healthcontroller).

## Authorization

Roles are stored on the user (`users.role_id` → `roles`). `App\Services\Authorization` provides:

```php
use App\Services\Authorization;

Authorization::currentRole();                 // e.g. 'admin' or 'guest'
Authorization::hasAnyRole(['admin', 'editor']);
```

The role comparison is an exact match. There is no role hierarchy and no per-permission table.

## Security Notes

- Set `define('APP_DEBUG', false);` in production.
- Client IP comes from `REMOTE_ADDR`. Behind a reverse proxy, make the proxy set `REMOTE_ADDR` (for example with `mod_remoteip` or nginx `realip`). `X-Forwarded-For` is ignored on purpose.
- Rotate `APP_KEY`, database passwords, and Turnstile keys if they were ever committed or shared.
- Password hashing uses Argon2id with OWASP minimum parameters (19 MiB, 2 iterations, 1 lane). Existing hashes are upgraded on the next successful login.

See [docs/README.md](docs/README.md) for detailed documentation.

## Project Structure

```
bin/            CLI: migrate.php, create_admin.php
public/         Web root (index.php, assets, .htaccess)
src/
  Controllers/  HomeController, UserController, DashboardController, HealthController, FileController
  Entities/     User
  Repositories/ UserRepository
  Abstracts/    AbstractController, AbstractRepository
  Middleware/   SecurityHeaders, RateLimiter, RequestLogger, ThreatLogger
  Migrations/   Migration files and SQL dumps
  Services/     Route.php, Authorization, Csrf, Database, Mail, ...
  Views/        PHP templates
tests/          PHPUnit tests
docs/           Documentation
```

## Automatic formatting

Development installs (composer install) enable PHP CS Fixer before each commit. Fully staged PHP files are formatted with PSR-12 and four spaces, then staged again. For partially staged files, only the staged version is checked. If blocked, format the file and use git add -p to select your changes again.

- `composer format`: format project PHP files.
- `composer format:check`: preview changes without writing.
- `composer hooks:install`: reinstall the local hook.

Every commit runs GrumPHP after formatting. PHP CS Fixer checks project style, PHPStan analyzes the source, and PHPUnit runs the full test suite. Run `composer check` to repeat these checks. They inspect the working tree, so unstaged errors may also block a commit. Fix remaining errors before retrying. The project installs its own hook instead of the GrumPHP Composer plugin so formatting happens before checks.
