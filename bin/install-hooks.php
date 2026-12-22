<?php

declare(strict_types=1);

// Only install in the project's own development checkout.
$root = dirname(__DIR__);
if (PHP_SAPI !== 'cli' || !file_exists("$root/.git") || !is_file("$root/vendor/bin/grumphp")) {
    exit;
}
chdir($root);
exec('git config --get core.hooksPath', $custom, $status);
if ($status === 0) {
    echo "Custom Git hooks path detected. Add .githooks/pre-commit to your existing hook.\n";
    exit;
}
$hooks = exec('git rev-parse --git-path hooks', $output, $status);
if ($status !== 0 || !$hooks) {
    throw new RuntimeException('Cannot locate Git hooks.');
}
if (!is_dir($hooks) && !mkdir($hooks, 0755, true)) {
    throw new RuntimeException('Cannot create Git hooks directory.');
}
foreach (['pre-commit', 'commit-msg'] as $name) {
    $path = "$hooks/$name";
    if (!is_file($path)) {
        continue;
    }
    $content = file_get_contents($path);
    if (str_contains($content, 'vendor/bin/grumphp') && !is_file('vendor/bin/grumphp')) {
        if (file_exists("$path.grumphp-backup") || !rename($path, "$path.grumphp-backup")) {
            throw new RuntimeException("Cannot back up $path.");
        }
    } elseif ($name === 'pre-commit' && !str_contains($content, '# Native MVC: PHP CS Fixer')) {
        echo "Existing pre-commit hook preserved. Add .githooks/pre-commit to it manually.\n";
        exit;
    }
}
$script = str_replace("\r\n", "\n", file_get_contents('.githooks/pre-commit'));
if (!file_put_contents("$hooks/pre-commit", $script) || !chmod("$hooks/pre-commit", 0755)) {
    throw new RuntimeException('Cannot install pre-commit hook.');
}
echo "GrumPHP pre-commit hook installed with automatic formatting.\n";
