# Install a new project

Use a fresh checkout of the tracked template, not a copy of private configuration, uploads, logs or reference projects. Use PHP 8.4+, Composer 2 and MySQL 8. Install pdo_sqlite for tests.

1. Create a dedicated empty database and a user with privileges on that database only. For example, as a database administrator:

```sql
CREATE DATABASE myapp CHARACTER SET utf8mb4;
CREATE USER 'myapp'@'localhost' IDENTIFIED BY 'replace-with-a-random-password';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, REFERENCES, DROP ON myapp.* TO 'myapp'@'localhost';
```

2. Run `composer install` and `php bin/install.php local`. This creates config.local.php with a unique key. Rerunning does not overwrite it.
3. Edit the [settings](03-configuration.md). Use localhost for DB_HOST with the account above. Configure SMTP if sending email.
4. Run `php bin/install.php local --finish`. This validates settings, prepares directories and applies pending migrations. It does not create database accounts or send mail.
5. Run `php bin/create_admin.php you@example.org` in a private terminal. Store the generated password securely. Existing accounts are not modified.
6. Run `php -S localhost:8000 -t public`. Open http://localhost:8000/ready, then /login. Verify /dashboard, /dashboard/admin and logout.

For deployment see [production](22-shared-hosting-deployment.md). For an existing installation preserve APP_KEY and database credentials; back up before applying migrations.
