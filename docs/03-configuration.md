# Configuration

[config.example.php](../config.example.php) lists the settings. The installer generates a private PHP file with global define() constants at the project root. config.php loads config.prod.php if present, otherwise config.local.php. There is no merging, hostname detection or request override. Keep one profile per checkout. A broken production file never falls back to local.

- APP_URL: public origin including any mount path, without trailing slash, query or fragment. Use HTTPS in production. APP_ENV is derived. APP_DEBUG is off by default and must be false in production. APP_TIMEZONE accepts a PHP timezone such as Europe/Paris.
- APP_KEY: generated 32-byte secret encoded as 64 hex digits. Back it up privately. Changing it makes existing encrypted data unreadable.
- DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS: MySQL credentials. Production requires a password.
- MAIL_HOST: leave empty when not sending. Set MAIL_FROM_ADDRESS, MAIL_USERNAME, MAIL_PASSWORD, MAIL_PORT and MAIL_ENCRYPTION for [SMTP](17-email.md). Use tls on 587 or ssl on 465. Setup validates settings, not delivery.
- TURNSTILE_SITE_KEY and TURNSTILE_SECRET_KEY: both required in production. Leave both empty to skip verification locally.
- SESSION_LIFETIME and SESSION_IDLE_TIMEOUT are seconds. RATE_LIMIT_LOGIN is the allowed attempts per IP per RATE_LIMIT_WINDOW seconds.
- LOG_LEVEL controls Monolog. Keep LOG_PATH and STORAGE_PATH relative to the project root and outside public. Ensure the web user can write there.

Example: `define('DB_PORT', 3306);` and `define('APP_DEBUG', false);`. Use APP_URL directly in views and services. Never commit generated files.
