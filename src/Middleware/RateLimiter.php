<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Services\Database;
use App\Services\Logger;
use PDOException;

/**
 * IP/User-Based Rate Limiter — Fixed Window Counter.
 *
 * Limits the number of requests a client can make within a configurable
 * time window. Counters live in the `rate_limits` MySQL table (migration
 * 2024_004), so limits are shared across PHP workers without extra services.
 *
 * Usage in controllers:
 *   RateLimiter::check('login', 5, 60);   // 5 attempts per 60 seconds
 *   RateLimiter::check('api', 60, 60);    // 60 requests per 60 seconds
 *
 * The router can also call it automatically for annotated routes.
 */
final class RateLimiter
{
    /**
     * Checks the rate limit for the current client.
     *
     * @param string   $action  The action being rate-limited (e.g., 'login', 'api').
     * @param int      $maxAttempts Maximum allowed attempts in the window.
     * @param int      $windowSeconds Length of the fixed window in seconds.
     * @param string|null $identifier Custom identifier (defaults to client IP).
     * @return bool True if the request is allowed, false if rate-limited.
     */
    public static function check(
        string  $action,
        int     $maxAttempts = 60,
        int     $windowSeconds = 60,
        ?string $identifier = null,
    ): bool {
        $identifier ??= filter_var($_SERVER['REMOTE_ADDR'] ?? '', FILTER_VALIDATE_IP) ?: '0.0.0.0';
        $key        = hash('sha256', "{$action}:{$identifier}");

        // Every request counts, including rejected ones, so hammering cannot skip the limit.
        $attempts = self::hit($key, $windowSeconds);

        if ($attempts > $maxAttempts) {
            self::sendRateLimitHeaders($maxAttempts, 0, $windowSeconds);

            try {
                Logger::channel('security')->warning('Rate limit exceeded', [
                    'action'  => $action,
                    'ip'      => $identifier,
                    'limit'   => $maxAttempts,
                    'window'  => $windowSeconds,
                ]);

                // Log in Fail2Ban-compatible format.
                ThreatLogger::log('rate_limit', $identifier, [
                    'action'   => $action,
                    'attempts' => $attempts,
                ]);
            } catch (\Throwable) {
            }

            return false;
        }

        self::sendRateLimitHeaders($maxAttempts, $maxAttempts - $attempts, $windowSeconds);

        return true;
    }

    /**
     * Enforces the rate limit — returns 429 and exits if exceeded.
     */
    public static function enforce(
        string  $action,
        int     $maxAttempts = 60,
        int     $windowSeconds = 60,
        ?string $identifier = null,
    ): void {
        if (!self::check($action, $maxAttempts, $windowSeconds, $identifier)) {
            http_response_code(429);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'status' => 'error',
                'errors' => ['Too many requests. Please try again later.'],
                'meta'   => ['retry_after' => $windowSeconds],
            ]);
            exit;
        }
    }

    /**
     * Sends standard rate-limit HTTP headers.
     */
    private static function sendRateLimitHeaders(int $limit, int $remaining, int $reset): void
    {
        header("X-RateLimit-Limit: {$limit}");
        header('X-RateLimit-Remaining: ' . max(0, $remaining));
        header("Retry-After: {$reset}");
    }

    /**
     * Atomically counts one attempt in the current fixed window and returns the window total.
     *
     * The UPDATE runs first so concurrent requests cannot both read the same count.
     */
    private static function hit(string $key, int $windowSeconds): int
    {
        $pdo     = Database::getInstance();
        $now     = time();
        $expires = $now + $windowSeconds;

        // Remove expired windows occasionally, so the table does not grow forever.
        if (random_int(1, 100) === 1) {
            $pdo->prepare('DELETE FROM `rate_limits` WHERE `expires_at` <= :now')
                ->execute([':now' => $now]);
        }

        $update = $pdo->prepare(
            'UPDATE `rate_limits`
                SET `hits` = CASE WHEN `expires_at` <= :now1 THEN 1 ELSE `hits` + 1 END,
                    `expires_at` = CASE WHEN `expires_at` <= :now2 THEN :expires ELSE `expires_at` END
              WHERE `key_hash` = :key'
        );
        $params = [':now1' => $now, ':now2' => $now, ':expires' => $expires, ':key' => $key];

        $update->execute($params);

        if ($update->rowCount() === 0) {
            try {
                $pdo->prepare('INSERT INTO `rate_limits` (`key_hash`, `hits`, `expires_at`) VALUES (:key, 1, :expires)')
                    ->execute([':key' => $key, ':expires' => $expires]);

                return 1;
            } catch (PDOException) {
                // Another request inserted the row first, so count against it.
                $update->execute($params);
            }
        }

        $select = $pdo->prepare('SELECT `hits` FROM `rate_limits` WHERE `key_hash` = :key');
        $select->execute([':key' => $key]);

        return (int) $select->fetchColumn();
    }
}
