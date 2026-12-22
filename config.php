<?php

declare(strict_types=1);

// The server's files select the profile, never an HTTP header or query parameter.
if (is_file(__DIR__ . '/config.prod.php')) {
    define('IS_PROD', true);
    define('APP_ENV', 'production');
    require __DIR__ . '/config.prod.php';
} elseif (is_file(__DIR__ . '/config.local.php')) {
    define('IS_PROD', false);
    define('APP_ENV', 'development');
    require __DIR__ . '/config.local.php';
} else {
    throw new RuntimeException('Run php bin/install.php local or prod first.');
}

if (!filter_var(APP_URL, FILTER_VALIDATE_URL)
    || !preg_match('~^https?://[^/?#@]+(?:/[\w./-]*)?$~iD', APP_URL)
    || str_ends_with(APP_URL, '/')
    || (IS_PROD && !str_starts_with(APP_URL, 'https://'))) {
    throw new RuntimeException('Set APP_URL without a trailing slash. Production requires HTTPS.');
}
if (!preg_match('/^[a-f0-9]{64}$/iD', APP_KEY)) {
    throw new RuntimeException('APP_KEY must contain 64 hex characters.');
}
if (IS_PROD && APP_DEBUG !== false) {
    throw new RuntimeException('Disable APP_DEBUG in production.');
}
if (trim(DB_NAME) === '' || trim(DB_HOST) === '' || trim(DB_USER) === '' || (IS_PROD && DB_PASS === '')) {
    throw new RuntimeException('Set database credentials. Production requires a password.');
}
if ((TURNSTILE_SITE_KEY === '') !== (TURNSTILE_SECRET_KEY === '') || (IS_PROD && TURNSTILE_SECRET_KEY === '')) {
    throw new RuntimeException('Set both Turnstile keys. Required in production.');
}
foreach (['DB_PORT', 'MAIL_PORT', 'SESSION_LIFETIME', 'SESSION_IDLE_TIMEOUT', 'RATE_LIMIT_LOGIN', 'RATE_LIMIT_WINDOW'] as $setting) {
    $value = constant($setting);
    if (!is_int($value) || $value < 1 || (str_ends_with($setting, '_PORT') && $value > 65535)) {
        throw new RuntimeException("Invalid $setting.");
    }
}
if (MAIL_HOST !== '') {
    if (!filter_var(MAIL_FROM_ADDRESS, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('Set a valid MAIL_FROM_ADDRESS.');
    }
    if (IS_PROD && !in_array(MAIL_ENCRYPTION, ['tls', 'ssl', 'smtps', 'starttls'], true)) {
        throw new RuntimeException('SMTP requires TLS in production.');
    }
}
if (!date_default_timezone_set(APP_TIMEZONE)) {
    throw new RuntimeException('Invalid APP_TIMEZONE.');
}
