# Modernization Plan

Status: **Decisions recorded. Waiting for your go-ahead to start Phase 0.** No code has been changed yet.

## Decisions (from your answers)

| Question | Decision |
|---|---|
| PHP target | **8.4** (`composer.json` `^8.4`, Docker `php:8.4-fpm-alpine`) |
| PHPStan level | **8** |
| Redis / Predis | **Remove.** Rate limiting moves to MySQL. Drop `predis/predis` and the Redis service. |
| Unused modules (`Cache`, `ResponseCompressor`, `FileUpload`, `ImageProcessor`, `CircuitBreaker`, `Cors`) | **Delete** (section 3, after your go-ahead for each phase) |
| `implementation_plan.md` | **Keep** as history |
| `readme.fr.md` | **Keep in sync** with `README.md` |
| `composer.lock` | **Commit it** and remove it from `.gitignore` |

## 0. Baseline (verified, not assumed)

| Check | Result |
|---|---|
| Git | Clean on `main`. No uncommitted changes. |
| PHP runtime here | 8.4.15 (CLI) |
| `composer test` (PHPUnit 12) | 42 tests, 82 assertions, **OK** |
| `phpstan analyse` (level 6, `src/`) | **No errors** |
| Docs test count | `docs/19-testing.md` says 42. Matches. |

## 1. Current state

### 1.1 What exists (summary)

- **Entry**: `public/index.php` → `src/init.php` (autoload, `Config::boot()`, error handler, session hardening, security headers, request log) → `src/Services/router.php`.
- **Routing**: `#[Route]` attributes on controller methods. Controllers are found by globbing `src/Controllers/*.php`, then **reflected on every request**. Auth (`authRequired`), RBAC (`roles`), and ABAC (`permissions`) are checked in the same loop. CSRF is checked for non-GET requests.
- **Data**: singleton PDO `Database`, `AbstractRepository`, migrations in `src/Migrations` (`001` users, `002` roles/permissions, `003` jobs).
- **Security**: AES-256-GCM with HKDF (`Encryption`), Argon2id (`PasswordHasher`), per-form CSRF (`Csrf`), `Validator`, `RateLimiter` on login, `Turnstile`, `ThreatLogger`, `SecurityHeaders` (CSP and HSTS sent from PHP).
- **Infra**: Docker Compose (`app` PHP-FPM, `web` nginx, `db` MySQL 8, `redis`, `mailpit`). `public/.htaccess` routes to `index.php`. Shared hosting is supported by the docs.
- **Tests**: 4 unit test classes (Csrf, Encryption, PasswordHasher, Validator). `tests/Integration/` is empty (`.gitkeep` only).
- **Docs**: 25 files in `docs/` (23 numbered, `README.md`, `SECURITY.md`), about 5,000 lines in total, plus `readme.md` (about 700 lines) and `readme.fr.md`.

### 1.2 What is redundant, slow, or complicated

**Redundant or likely unused (no call sites in `src/`, `bin/`, `public/`, or `tests/` outside their own files):**
- `Middleware/Cors.php`. The docs and `implementation_plan.md` describe it as wired in. It is not.
- `Services/Cache.php` and `Services/ResponseCompressor.php`. Documented, but no runtime use.
- `Services/FileUpload.php` and `Services/ImageProcessor.php`. `FileController::serve` reads storage directly and does not use them.
- `Services/CircuitBreaker.php`. Only documented.
- `Services/Hydration.php` trait. Used only by `Entities/User.php`, and its only purpose is a reflection-based constructor.

**Slow:**
- `router.php` globs and reflects every controller on **every request**. The plan's "cache route table" item is not done.
- Health and readiness checks are not cached (minor).

**Complicated / over-documented:**
- 25 docs. `23-component-reference.md` (951 lines) repeats the other docs. Several topic docs overlap (`02-architecture` vs `README`, `11-api` vs `04-routing` vs `05-controllers`).
- `readme.md` (about 700 lines) duplicates `docs/`.
- `readme.fr.md` is **stale**. It mentions `config_example.php` (no longer exists), `use src\Services\Route` (the namespace is `App\`), and "PHP 8.0+" (the code requires 8.2+).

**Inconsistencies (verified):**
- `composer.json` requires `>=8.2`. Dockerfile uses `php:8.2-fpm-alpine`. Docs say "PHP 8.2+". You want 8.3+.
- `phpstan.neon` is at **level 6** and analyses only `src/`. You want strict.
- `composer.json` has `test` and `analyse` scripts. There is no `stan` or `lint` script.
- `public/.htaccess` has CSP (line 37) and HSTS (line 40) commented out. Headers are sent only from PHP. Shared hosting therefore has no static-file headers.
- `composer.lock` is tracked in git, but `.gitignore` ignores it.
- Migrations `004` (sessions) and `006` (rate_limits) from `implementation_plan.md` were never created.
- `implementation_plan.md` is an older 15-phase plan. Its "done" claims are partly wrong (see 1.3).
- `FileController` docblock promises owner-or-admin access. The code checks only `authRequired`. **Needs confirmation in Phase 1**, with a test.

**Security concerns (verified in code):**
- `ConfigRouter::getClientIp` trusts `HTTP_CLIENT_IP` and `X-Forwarded-For` with no proxy allowlist. Clients can spoof IP, which weakens rate limiting and IP session binding.
- `UserController::processLogin` writes the raw submitted email to the security log. `Logger` has `maskPiiInContext`, but it is not applied here.
- `tests/bootstrap.php` writes a `.env` with a random `APP_KEY` into the repo root if none exists. This is a side effect of running tests.
- `docker-compose.yml` hardcodes the MySQL passwords (`secret` / `app_password`).
- Port 443 is mapped in compose, but there is no TLS config in `docker/nginx/default.conf`.
- `opcache.ini` sets `validate_timestamps=0`. Code changes need a container restart, even in development.

### 1.3 `implementation_plan.md` verification

| Item | Status |
|---|---|
| Encryption to AES-256-GCM + HKDF (finding #1) | Done |
| Dashboard XSS escape (finding #13) | Done |
| Argon2id, per-form CSRF, Database singleton with safe PDO attributes | Done |
| `AbstractRepository` (streams, transactions, `isOwnedBy`) | Done |
| Route `roles` / `permissions`, Validator rules, Turnstile, RateLimiter on login | Done |
| Router duplicate block (Phase 4) | Done. One dispatch loop now. |
| Route table cache (Phase 4) | **Not done** |
| `SecurityHeaders` in PHP (finding #9) | Done (PHP side). `.htaccess` copy is **not done**. |
| `Middleware/Cors.php` wired in (Phase 9) | **Not done.** File exists, never called. |
| Migrations 004 (sessions) and 006 (rate_limits) (Phase 12) | **Not done** |
| Tests: RateLimiter, Turnstile, AuthFlow, router, DB (Phase 14) | **Not done.** Only 4 unit classes exist. |
| `SECURITY.md` at root (plan) | Lives at `docs/SECURITY.md` |
| PHP 8.2 Docker (plan) | Done, but you want 8.3+ |
| `opcache.validate_timestamps` toggle by environment | **Not done** (hardcoded 0) |

## 2. Target state

Same features. Fewer moving parts. One way to do each thing.

- **Request path**: `public/index.php` → `bootstrap` (env, errors, session, headers) → `Router` → controller action → plain PHP view. No reflection at request time. Compiled route table at `storage/cache/routes.php` (or `var/`), regenerated by a CLI command. Cache is rebuilt automatically when the cache file is missing or in dev.
- **Routing**: keep `#[Route]` attributes (the user-facing style is already simple). Add typed route params and named routes. Route compile step turns attributes into a plain PHP array.
- **Middleware**: small callables. Auth, role/permission, CSRF, and rate limit become named middleware. Security headers are set in one place.
- **Database**: one way to access the DB: `Database::pdo()` (lazy PDO) and `AbstractRepository`. No second path.
- **Validation**: one `Validator` with typed rules and clear messages.
- **Views**: plain PHP templates with one `e()` escape helper. No templating engine.
- **Config**: `.env` with safe defaults. Fail closed on missing `APP_KEY` in production. No secrets in code.
- **Errors**: detailed in dev, generic in production, always logged.
- **Tooling**: `composer test`, `composer stan` (PHPStan **level 8**, or max if you choose), `composer lint` (PHP-CS-Fixer or PHPCS PSR-12 check). Add `composer bench` (see Phase 6).
- **Docs**: `README.md` (quick start), `docs/ARCHITECTURE.md` (request flow), `docs/DEPLOYMENT.md` (Docker and shared hosting), `docs/SECURITY.md`. `readme.fr.md` synced.
- **Target runtime**: PHP **8.4**. Docker image `php:8.4-fpm-alpine`.

## 3. Proposed deletions (need your approval, not yet executed)

| Item | Reason | Proposed action |
|---|---|---|
| `Middleware/Cors.php` | Not wired in. Documented but dead. | Delete, or wire in behind an opt-in config flag. **Your choice.** |
| `Services/Cache.php` + `ResponseCompressor.php` | No call sites. | Delete, or move to an optional `src/Optional/` folder. **Your choice.** |
| `Services/FileUpload.php` + `ImageProcessor.php` | No call sites. `FileController` does not use them. | Delete, or keep as a separate opt-in module. **Your choice.** |
| `Services/CircuitBreaker.php` | No call sites. | Delete. |
| `Services/Hydration.php` trait | Only `User` uses it. Reflection-based. Replaceable by an explicit `fromRow()` in `User`. | Delete the trait, add `User::fromRow()`. |
| `docs/23-component-reference.md` | Duplicates the other docs. | Delete. |
| `docs/01`–`21` (except the ones kept below) | Replaced by the 4 new docs. | Delete after merging content. |
| `readme.md` (long) | Duplicates docs. | Shorten to quick start, or merge into `README.md`. |
| `implementation_plan.md` | Old plan, partly inaccurate. | Delete. Keep this file's history in git. **Your choice.** |
| Redis/Predis (`predis/predis`, `redis` in Docker) | Only used by `Cache` and `RateLimiter`. | Keep only if you want Redis rate limiting. Otherwise MySQL-backed rate limiting. **Your choice.** |

Nothing above will be removed until you say so.

## 4. Phased changes (each phase is one reviewable PR or commit series on branch `modernize`)

Each phase ends with: `composer test`, `composer stan`, `composer lint`, and a short summary.

### Phase 0. Branch and baseline
- Create `modernize` from `main`. Commit this plan file.
- Record baseline: 42 tests OK, PHPStan level 6 OK.
- Verify the `FileController` owner-or-admin gap with a failing test (no fix yet).

### Phase 1. Tooling and strict typing
- Require PHP `^8.4` in `composer.json`. Update `Dockerfile` to `php:8.4-fpm-alpine`.
- Add `declare(strict_types=1)` to all files. Fix the errors this exposes.
- PHPStan: raise to level 8, scan `src/` and `tests/`. Exclude only views and migrations that need it.
- Add `composer stan` and `composer lint` scripts. Keep `composer test` and `analyse` as aliases during transition.
- Commit `composer.lock`, or remove it from `.gitignore`, consistently. **Your choice: I recommend committing it for apps.**

### Phase 2. Remove dead code (after your approval of section 3)
- Delete the approved classes, the trait, and their docs. One commit per feature.
- Run tests and PHPStan after each deletion.

### Phase 3. Config and bootstrap
- `Config` reads `.env` with safe defaults. Fail on missing `APP_KEY` in production only.
- `tests/bootstrap.php` must not write files into the repo. Use an env array for tests.
- Log-redaction: mask email in the security log (`processLogin`).
- Fix `getClientIp`: trust `X-Forwarded-For` only from an allowlist of proxies (`TRUSTED_PROXIES` in `.env`).

### Phase 4. Routing: compiled route table
- New `Router` that reads a compiled array (`storage/cache/routes.php`).
- CLI `bin/routes` builds the cache. Dev mode rebuilds when a controller file changes (checked with `filemtime`). Production never reflects at request time.
- Keep `#[Route]` attributes as the source. Keep the existing `path`, `methods`, `name`, `authRequired`, `roles`, `permissions` parameters so controllers do not change.
- Tests: route matching, method mismatch (405), typed params, named route URL generation.

### Phase 5. Security headers and HTTP caching
- Put CSP, X-Frame-Options, Referrer-Policy, and HSTS in one place. Keep the PHP path. Remove the commented-out block in `.htaccess` (or add the equivalent `Header` lines, which are safe on shared hosting).
- Add ETag and Cache-Control helpers for static and dynamic responses. Keep them opt-in per route.
- Tests: headers present, ETag returns 304 when `If-None-Match` matches.

### Phase 6. Performance benchmark
- `bin/bench.php`: runs N requests against a URL (or in-process against the router with a fake request) and prints req/s, p50, p95.
- Record **before** (on `main`) and **after** (on `modernize`) in `docs/ARCHITECTURE.md` (or the final summary). Use the same machine and OPcache settings.

### Phase 7. Database layer
- Keep `AbstractRepository`. Make the PDO connection lazy and remove any second access path.
- Migrations: create the missing `sessions` (004) and `rate_limits` (006) only if they are needed by Phase 8. Otherwise drop them from the plan.
- Tests: repository CRUD on SQLite in-memory (fast, no MySQL needed), transaction rollback, `isOwnedBy`.

### Phase 8. Auth, CSRF, rate limiting
- Move rate limiting to a middleware. Decide: MySQL table (no Redis) or Redis (Predis). **Your choice.**
- Tests: login rate limit trips after N attempts, CSRF rejected on POST without token, session cookie flags (HttpOnly, Secure, SameSite), `password_hash`/`password_verify` roundtrip.

### Phase 9. Validation and views
- One `Validator` API. Keep the clear messages.
- Add `e()` helper. Use it in every view.
- Tests: rule behavior that is not yet covered (required, email, length, in, matches).

### Phase 10. Error handling
- One handler: detailed in dev (`APP_DEBUG=true`), generic in production, always logged to `logs/`.
- Tests: production response has no stack trace, dev response has one, both log.

### Phase 11. Docs and deployment
- Write `README.md`, `docs/ARCHITECTURE.md`, `docs/DEPLOYMENT.md`, keep `docs/SECURITY.md`.
- Update `readme.fr.md` so it matches the English README.
- Replace hardcoded compose passwords with `.env` values. Add TLS note or remove the 443 mapping (**your choice**).
- Verify: `docker-compose up` starts and `/` returns 200. Shared hosting checklist (no shell needed, `public/` as web root).

### Phase 12. Final verification and summary
- Full run: tests, PHPStan, lint, benchmark, `docker-compose up` smoke test.
- Final summary: removed, simplified, added, performance numbers, migration guide.

## 5. Breaking changes and migration

| Change | Who is affected | Migration |
|---|---|---|
| PHP 8.2 → 8.4 | Anyone on PHP below 8.4 (including older shared hosts) | Upgrade PHP, or stay on the previous tag. |
| Removed classes (after approval) | Projects using them | Delete the call sites, or copy the class into your project. |
| `Hydration` trait removed | `User` and any entity using it | Add a `fromRow()` static constructor. |
| Compiled routes | Anyone editing controllers | Run `php bin/routes` after changing `#[Route]`. Dev rebuilds automatically. |
| Strict types and PHPStan level 8 | Code with loose types | Add types and fix warnings. |
| Trusted proxies | Behind a load balancer | Set `TRUSTED_PROXIES` in `.env`. Otherwise client IP is the socket IP. |
| `readme.md` / `docs/` reduced | Links to old docs | Use the new 4 docs. |
| `.env` no longer created by tests | Test setup | Copy `.env.example` once. |

## 6. Risks and per-phase verification

| Risk | Mitigation | Verified by |
|---|---|---|
| Breaking existing controllers when moving routing | Keep attribute syntax; add route-table tests first | Phase 4 tests, manual `/login` and `/dashboard` |
| Dropping a feature you still use | Section 3 needs your approval first | Your approval |
| Shared hosting without shell cannot run `bin/routes` | Commit the compiled file, or build it on first request in dev only | Shared-hosting checklist in Phase 11 |
| Docker and PHP version mismatch | Single version change in Dockerfile and composer.json | `docker-compose up` in Phase 11 |
| Strict types break runtime code | Phase 1 fixes errors before any refactor | PHPStan level 8 green |
| OPcache stale code in Docker | Document `validate_timestamps` per env | Phase 11 smoke test |
| Test bootstrap side effects | Remove `.env` write | Run tests in a clean checkout |

## 7. Open items (still unanswered, default shown)

1. **Shared-hosting PHP version**: needed before Phase 11. Docs claim 8.2+. If your host is below 8.4, the 8.4 target breaks shared hosting.
2. **TLS on port 443**: default is to remove the 443 mapping and document a reverse proxy for TLS. Tell me if you want to keep it.
3. **Hardcoded DB passwords in `docker-compose.yml`**: default is to move them to `.env`.

I will not start Phase 0 until you confirm the plan and answer item 1.
