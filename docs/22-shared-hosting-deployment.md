# Production deployment

1. Deploy tracked application files outside the web root. Set the document root to public/ only. Enable Apache mod_rewrite and allow the public rewrite rules, or use an equivalent front controller. Do not expose the repository root. Enforce HTTPS at the server.
2. Run `composer install --no-dev --optimize-autoloader` and `php bin/install.php prod`. If shell access is unavailable, build privately and transfer the release securely; never expose CLI scripts over HTTP.
3. Edit config.prod.php using the [configuration guide](03-configuration.md). Set the HTTPS URL, database password, Turnstile keys for this domain and SMTP details. Keep private files across releases. Disable PHP display_errors.
4. Back up the database. Run `php bin/install.php prod --finish` from a trusted CLI with migration privileges. Use a runtime account with only required data permissions afterwards. Create the first admin as described in [setup](01-getting-started.md).
5. Expect HTTP 200 from [GET /ready](05-controllers.md#healthcontroller). Separately verify login, logout, role restrictions and delivery to a controlled mailbox. Check logs for errors. On subsequent releases preserve keys and uploads, review migrations and run `php bin/migrate.php up`.
