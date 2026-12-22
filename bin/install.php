<?php

declare(strict_types=1);

use App\Services\Database;
use App\Services\Migrator;

if (PHP_SAPI !== 'cli') {
    exit;
}
$root = dirname(__DIR__);
require "$root/vendor/autoload.php";

$profile = $argv[1] ?? '';
if (!in_array($profile, ['local', 'prod'], true)) {
    fwrite(STDERR, "Usage: php bin/install.php local|prod [--finish]\n");
    exit(1);
}
$file = "$root/config.$profile.php";
if ($profile === 'local' && is_file("$root/config.prod.php")) {
    fwrite(STDERR, "Production config is active. Use a separate local checkout.\n");
    exit(1);
}
if (!is_file($file)) {
    umask(0077);
    $handle = fopen($file, 'x');
    if (!$handle) {
        exit(1);
    }
    $template = file_get_contents("$root/config.example.php");
    fwrite($handle, str_replace("'APP_KEY', ''", "'APP_KEY', '" . bin2hex(random_bytes(32)) . "'", $template));
    fclose($handle);
}
if (($argv[2] ?? '') !== '--finish') {
    echo "Check config.$profile.php: URL, database name, credentials, SMTP and Turnstile.\n";
    echo "Then run php bin/install.php $profile --finish\n";
    exit;
}
try {
    require_once dirname(__DIR__) . '/config.php';
    try {
        Database::getInstance();
    } catch (RuntimeException $error) {
        if ($profile !== 'local' || DB_DRIVER !== 'mysql' || $error->getCode() !== 1049
            || !in_array(DB_HOST, ['localhost', '127.0.0.1', '::1'], true)) {
            throw $error;
        }
        if (!preg_match('/^[A-Za-z0-9_-]{1,64}$/D', DB_NAME)) {
            throw new RuntimeException('Create the database manually or use letters, digits, underscores and hyphens in DB_NAME.');
        }
        try {
            $server = new PDO('mysql:host=' . DB_HOST . ';port=' . DB_PORT, DB_USER, DB_PASS);
            $server->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4');
            unset($server);
        } catch (PDOException) {
            throw new RuntimeException('Cannot create the local database. Create DB_NAME in phpMyAdmin and check the account privileges.');
        }
        Database::getInstance();
    }
    foreach (['logs', 'storage/uploads', 'storage/cache'] as $dir) {
        if (!is_dir("$root/$dir") && !mkdir("$root/$dir", 0700, true)) {
            throw new RuntimeException("Cannot create $dir");
        }
    }
    (new Migrator())->up();
    echo "Setup complete. Run php bin/create_admin.php your@email.example\n";
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
