# Architecture

A small, plain-PHP MVC template. No framework runtime, no container, no queue. One front controller, attribute-based routes, PDO, and server-rendered views.

---

## Request Lifecycle

```
public/index.php
  └─ src/init.php            Load .env, error handling, session, security headers
       └─ src/Services/router.php
            1. Find the #[Route] that matches the path and method
            2. CSRF check for POST/PUT/PATCH/DELETE
            3. Auth guard (authRequired)
            4. Role check (roles)
            5. Call the controller method
                 └─ 404 → HomeController::page404()
```

Route discovery uses Reflection on `#[Route]` attributes in `src/Controllers/`.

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
│   ├── Controllers/             HomeController, UserController, HealthController, FileController
│   ├── Entities/                Plain data objects (User)
│   ├── Middleware/              SecurityHeaders, RateLimiter, RequestLogger, ThreatLogger
│   ├── Migrations/              Numbered migrations + DB_Empty_Tables.sql
│   ├── Repositories/            UserRepository
│   ├── Services/                Config, ConfigRouter, Csrf, Database, Encryption,
│   │                            Logger, Mail, Migrator, PasswordHasher, Route,
│   │                            Turnstile, Validator, Authorization, ApiResponse, router.php
│   ├── Views/                   home/, user/, dashboard/, includes/
│   └── init.php                 Bootstrap
├── tests/                       PHPUnit
├── .env / .env.example
└── composer.json
```

---

## Design Notes

| Topic | Approach |
|-------|----------|
| Config | `Config` reads `.env` once and caches it in memory for the request |
| Database | `Database` is a single PDO connection per request |
| Routing | `#[Route]` attributes, no route file to maintain |
| Authorization | One role per user, checked with `roles:` on the route |
| Rate limits | `RateLimiter` stores counters in the `rate_limits` table |
| Passwords | Argon2id via `PasswordHasher`; hashes are upgraded on login when parameters change |
| Encryption | AES-256-GCM via `Encryption`, key from `APP_KEY` |
| Bot protection | Cloudflare Turnstile via `Turnstile` (dev bypass when the secret is empty outside production) |
| Logging | Monolog via `Logger`; security and threat events go to their own channels |
| Email | PHPMailer via `Mail` |

---

## What Is Not Included

This template is intentionally small. It has no job queue, no Redis or other cache layer, no Docker setup, no file-upload or image pipeline, no CORS middleware, and no ABAC permission system. For those needs, start a Symfony project.
