<?php

declare(strict_types=1);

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
    echo "Edit config.$profile.php: URL, empty MySQL database, credentials, SMTP and Turnstile.\n";
    echo "Then run php bin/install.php $profile --finish\n";
    exit;
}
try {
    require_once dirname(__DIR__) . '/config.php';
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
