# Documentation Index

**[Start here: install the app and build a complete page from A to Z](00-app-from-a-to-z.md)**

Technical documentation for the Empty MVC Template (native PHP).

## Table of Contents

| # | Document | Description |
|---|----------|-------------|
| 01 | [Getting Started](01-getting-started.md) | Installation, prerequisites, first-run setup |
| 02 | [Architecture](02-architecture.md) | Request lifecycle, directory structure |
| 03 | [Configuration](03-configuration.md) | PHP profiles and global constants |
| 04 | [Routing](04-routing.md) | Controller route attributes, HTTP method spoofing |
| 05 | [Controllers](05-controllers.md) | Built-in routes, [health and readiness](05-controllers.md#healthcontroller), views and redirects |
| 06 | [Security](06-security.md) | Encryption, password hashing, CSRF, security headers |
| 07 | [Authentication](07-authentication.md) | Login flow, session management |
| 08 | [Authorization](08-authorization.md) | Roles and route role checks |
| 09 | [Database](09-database.md) | PDO singleton, AbstractRepository, migrations |
| 10 | [Validation](10-validation.md) | Validator rules, custom messages |
| 11 | [API Development](11-api-development.md) | ApiResponse, rate limiting |
| 14 | [Logging](14-logging.md) | Structured logging, request logger, threat logger |
| 17 | [Email](17-email.md) | Mail service, SMTP configuration, templates |
| 19 | [Testing](19-testing.md) | PHPUnit, PHPStan |
| 20 | [Cloudflare Turnstile](20-turnstile.md) | Bot protection setup and verification |
| 22 | [Shared Hosting Deployment](22-shared-hosting-deployment.md) | Deployment guide for cPanel/Plesk |
| — | [Security Runbook](SECURITY.md) | Operational security procedures |

## Quick Links

- **New to the project?** Start with [Getting Started](01-getting-started.md)
- **Building a feature?** See [Controllers](05-controllers.md) → [Database](09-database.md) → [Validation](10-validation.md)
- **Complex project?** Use Symfony instead of this template.
- **Security concern?** See [Security](06-security.md) and the [Security Runbook](SECURITY.md)
