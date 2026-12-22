<?php

declare(strict_types=1);

namespace App\Services;

use PDO;
use PDOException;
use RuntimeException;

/**
 * Thread-safe Singleton Database Connection.
 *
 * Maintains a single PDO instance per request lifecycle, preventing
 * the overhead of creating new connections per repository.
 *
 * Usage:
 *   $pdo = Database::getInstance();
 *   $stmt = $pdo->prepare('SELECT ...');
 */
final class Database
{
    private static ?PDO $instance = null;

    /**
     * Returns the singleton PDO instance. Creates it on first call.
     *
     * @throws RuntimeException If the database connection fails.
     */
    public static function getInstance(): PDO
    {
        if (self::$instance === null) {
            self::$instance = self::connect();
        }

        return self::$instance;
    }

    /**
     * Establishes the PDO connection with hardened settings.
     */
    private static function connect(): PDO
    {
        try {
            $driver  = DB_DRIVER;
            $host    = DB_HOST;
            $port    = DB_PORT;
            $dbname  = DB_NAME;
            $charset = DB_CHARSET;

            if ($driver === 'pgsql') {
                $dsn = "pgsql:host={$host};port={$port};dbname={$dbname}";
            } else {
                $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset={$charset}";
            }

            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::ATTR_STRINGIFY_FETCHES  => false,
            ]);

            return $pdo;
        } catch (PDOException $e) {
            // Log the real error, throw a generic message.
            try {
                Logger::channel('database')->critical('Database connection failed', [
                    'message' => $e->getMessage(),
                    'host'    => DB_HOST,
                    'dbname'  => DB_NAME,
                ]);
            } catch (\Throwable) {
                error_log('DB CRITICAL: ' . $e->getMessage());
            }

            throw new RuntimeException('Database connection failed.', (int) ($e->errorInfo[1] ?? 0));
        }
    }

    /**
     * Checks if the database connection is alive.
     * Used by health check endpoints.
     */
    public static function isHealthy(): bool
    {
        try {
            $pdo = self::getInstance();
            $pdo->query('SELECT 1');
            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Replaces the shared connection (used by tests to inject SQLite).
     */
    public static function setInstance(PDO $pdo): void
    {
        self::$instance = $pdo;
    }

    /**
     * Resets the singleton (useful for testing).
     */
    public static function reset(): void
    {
        self::$instance = null;
    }

    // Prevent instantiation, cloning, and unserialization.
    private function __construct()
    {
    }
    private function __clone()
    {
    }
}
