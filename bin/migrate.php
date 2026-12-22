#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * Database Migration CLI.
 *
 * Usage:
 *   php bin/migrate.php up       — Run all pending migrations
 *   php bin/migrate.php down     — Roll back the last migration
 *   php bin/migrate.php status   — Show migration status
 */

require_once __DIR__ . '/../vendor/autoload.php';

use App\Services\Migrator;

require_once dirname(__DIR__) . '/config.php';

$command = $argv[1] ?? 'status';
$migrator = new Migrator();

match ($command) {
    'up'     => $migrator->up(),
    'down'   => $migrator->down(),
    'status' => $migrator->status(),
    default  => print("Usage: php bin/migrate.php [up|down|status]\n"),
};
