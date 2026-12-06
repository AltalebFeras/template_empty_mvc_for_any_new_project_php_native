<?php

/**
 * Migration: Create rate_limits table used by RateLimiter (fixed-window counters).
 */
return [
    'up' => "
        CREATE TABLE IF NOT EXISTS `rate_limits` (
            `key_hash`   CHAR(64) NOT NULL PRIMARY KEY,
            `hits`       INT UNSIGNED NOT NULL DEFAULT 0,
            `expires_at` INT UNSIGNED NOT NULL,
            INDEX `idx_rate_limits_expires` (`expires_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ",
    'down' => "DROP TABLE IF EXISTS `rate_limits`;",
];
