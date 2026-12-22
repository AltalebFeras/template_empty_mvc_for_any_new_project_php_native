# Architecture

A small, plain-PHP MVC template. No framework runtime, no container, no queue. One front controller, controller route attributes, PDO, and server-rendered views.

---

## Request Lifecycle

```
public/index.php
  └─ src/init.php            Load config.local.php / config.prod.php, error handling, session, security headers
       └─ src/Services/Route.php
            1. Find the action that matches the path and method
            2. CSRF check for POST/PUT/PATCH/DELETE
            3. Check session for protected actions
            4. Role check (roles)
            5. Call the controller method
                 └─ 404 → HomeController::page404()
```

Controllers declare routes with #[Route]. Discovery and guards live in [Route.php](../src/Services/Route.php).

---

## Directory Layout

```
├── bin/
│   ├── migrate.php              Run / roll back / inspect migrations
│   └── create_admin.php         Create an admin user
├── docs/                        Documentation
├── logs/                        Log files
├── public/                      Web root
│   ├── index.php                Front controller
│   ├── .htaccess                Apache rewrite + headers
│   └── assets/                  CSS, JS, images
├── src/
│   ├── Abstracts/
│   │   ├── AbstractController.php   render(), redirect(), view helpers
│   │   └── AbstractRepository.php   Generic CRUD over PDO
│   ├── Controllers/             HomeController, UserController, DashboardController, HealthController, FileController
│   ├── Entities/                Plain data objects (User)
│   ├── Middleware/              SecurityHeaders, RateLimiter, RequestLogger, ThreatLogger
│   ├── Migrations/              Numbered migrations + DB_Empty_Tables.sql
│   ├── Repositories/            UserRepository
│   ├── Services/                Route.php, Csrf, Database, Encryption,
│   │                            Logger, Mail, Migrator, PasswordHasher,
│   │                            Turnstile, Validator, Authorization, ApiResponse
│   ├── Views/                   home/, user/, dashboard/, includes/
│   └── init.php                 Bootstrap
├── tests/                       PHPUnit
├── config.example.php
└── composer.json
```

---

## Design Notes

| Topic | Approach |
|-------|----------|
| Config | config.php loads global constants from one private PHP file |
| Database | `Database` is a single PDO connection per request |
| Routing | Controller attributes discovered by src/Services/Route.php |
| Authorization | One role per user, checked with `roles:` on the route |
| Rate limits | `RateLimiter` stores counters in the `rate_limits` table |
| Passwords | Argon2id via `PasswordHasher`; hashes are upgraded on login when parameters change |
| Encryption | AES-256-GCM via `Encryption`, key from `APP_KEY` |
| Bot protection | Cloudflare Turnstile via `Turnstile` (dev bypass when the secret is empty outside production) |
| Logging | Monolog via `Logger`; security and threat events go to their own channels |
| Email | PHPMailer via `Mail` |

---

## What Is Not Included

This template is intentionally small. It has no job queue, no cache service, no Docker setup, no file-upload or image pipeline, no CORS middleware, and no ABAC permission system. For those needs, start a Symfony project.

## Frontend assets

The shared header links four local stylesheets in order: Bootstrap Icons (icons only), root.css (fonts and design tokens), global.css (reusable components), app.css (project overrides). Do not import them again. Change colors and typography in root.css; keep project rules in app.css. No frontend build step is required.

Vendored assets: bootstrap-icons 1.11.3, @fontsource-variable/fraunces 5.3.2 and @fontsource-variable/plus-jakarta-sans 5.3.1 (Latin, normal and italic). Keep the accompanying licenses. For additional scripts, add the appropriate font subsets and unicode ranges.
