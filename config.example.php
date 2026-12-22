<?php

declare(strict_types=1);

define('APP_URL', 'http://localhost:8000');
define('APP_KEY', '');
define('APP_TIMEZONE', 'UTC');
define('APP_DEBUG', false);

define('DB_DRIVER', 'mysql');
define('DB_CHARSET', 'utf8mb4');
define('DB_HOST', '127.0.0.1');
define('DB_PORT', 3306);
define('DB_NAME', '');
define('DB_USER', '');
define('DB_PASS', '');

define('MAIL_HOST', '');
define('MAIL_PORT', 587);
define('MAIL_ENCRYPTION', 'tls');
define('MAIL_USERNAME', '');
define('MAIL_PASSWORD', '');
define('MAIL_FROM_ADDRESS', '');
define('MAIL_FROM_NAME', '');
define('MAIL_ADMIN_ADDRESS', '');

define('TURNSTILE_SITE_KEY', '');
define('TURNSTILE_SECRET_KEY', '');

define('SESSION_LIFETIME', 7200);
define('SESSION_IDLE_TIMEOUT', 1800);

define('RATE_LIMIT_LOGIN', 5);
define('RATE_LIMIT_WINDOW', 60);

define('LOG_LEVEL', 'info');
define('LOG_PATH', 'logs');

define('STORAGE_PATH', 'storage');
