<?php

declare(strict_types=1);

use App\Services\Database;

if (PHP_SAPI !== 'cli') {
    exit;
}
require dirname(__DIR__) . '/vendor/autoload.php';
require_once dirname(__DIR__) . '/config.php';

$email = $argv[1] ?? '';
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Usage: php bin/create_admin.php email@example.com\n");
    exit(1);
}

$db = Database::getInstance();
$password = bin2hex(random_bytes(16));
$stmt = $db->prepare(
    "INSERT INTO users (first_name, last_name, email, password, is_activated, role_id)
     VALUES ('System', 'Admin', ?, ?, 1, 3)"
);
$stmt->execute([$email, App\Services\PasswordHasher::hash($password)]);
echo "Save this generated password in a password manager: $password\n";
