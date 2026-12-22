# Working on this template

Read [setup](docs/01-getting-started.md), [configuration](docs/03-configuration.md) and [routing](docs/04-routing.md) first.

- PHP 8.4+, strict types, App namespace, PSR-4. Keep features small: controller action, repository when needed, PHP view. Prefer an existing helper over a new abstraction.
- Treat ddbarber as reference material only. Do not copy client data, credentials, branding, dependencies or generated files into new projects.
- Never commit or print private config. Add defaults to config.example.php, validate in config.php and document the setting. Never regenerate keys on an upgrade.
- Use prepared queries and allowlist dynamic identifiers. Check ownership on individual records. Declare #[Route] above public actions in src/Controllers/*Controller.php. Keep discovery and dispatch in src/Services/Route.php. Use roles on routes, not only in menus. Escape output and include Csrf::inputField() on writes.
- For JSON actions use ApiResponse; AbstractController is optional. Both public [health probes](docs/05-controllers.md#healthcontroller) check the database. Verify HTTP 200 and 503, not just JSON `status`: `/health` uses the success envelope even when degraded.
- When adding a role, update the [login mapping](src/Controllers/UserController.php) as well as the migration and route access. Unmapped IDs become `user`; a missing session role defaults to `guest`.
- Add a new migration for deployed schemas. Do not run installation, rollback or tests on a live database. Use SQLite in memory for repository tests and an isolated MySQL schema for migration checks.
- Run composer validate, composer test, composer stan and composer audit. Lint changed PHP files, including views. Check guest, wrong-role, CSRF failure and successful flows for protected changes.
