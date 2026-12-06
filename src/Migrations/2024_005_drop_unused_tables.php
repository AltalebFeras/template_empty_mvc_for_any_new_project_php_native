<?php

/**
 * Migration: Drop tables for features removed in the simplification.
 *
 * - jobs: background queue (JobQueue / bin/worker.php) was removed.
 * - role_permissions / permissions: per-permission ABAC was replaced by a single role check.
 *
 * Rolling back does not recreate these tables; they are unused by the app.
 */
return [
    'up' => "
        DROP TABLE IF EXISTS `jobs`;
        DROP TABLE IF EXISTS `role_permissions`;
        DROP TABLE IF EXISTS `permissions`;
    ",
    'down' => "SELECT 1;",
];
