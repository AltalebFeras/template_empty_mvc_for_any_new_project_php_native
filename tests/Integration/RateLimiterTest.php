<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Middleware\RateLimiter;
use App\Services\Database;
use PDO;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(RateLimiter::class)]
final class RateLimiterTest extends TestCase
{
    private PDO $pdo;

    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:', options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $this->pdo->exec(
            'CREATE TABLE rate_limits (
                key_hash   TEXT PRIMARY KEY,
                hits       INTEGER NOT NULL DEFAULT 0,
                expires_at INTEGER NOT NULL
            )'
        );
        Database::setInstance($this->pdo);
    }

    protected function tearDown(): void
    {
        Database::reset();
    }

    public function testAllowsRequestsUpToTheLimitThenBlocks(): void
    {
        $this->assertTrue(RateLimiter::check('login', 2, 60, '203.0.113.5'));
        $this->assertTrue(RateLimiter::check('login', 2, 60, '203.0.113.5'));
        $this->assertFalse(RateLimiter::check('login', 2, 60, '203.0.113.5'));
    }

    public function testCountsEachClientSeparately(): void
    {
        RateLimiter::check('login', 1, 60, '203.0.113.5');

        $this->assertTrue(RateLimiter::check('login', 1, 60, '203.0.113.6'));
    }

    public function testStartsANewWindowAfterTheOldOneExpires(): void
    {
        RateLimiter::check('login', 1, 60, '203.0.113.5');
        $this->assertFalse(RateLimiter::check('login', 1, 60, '203.0.113.5'));

        $this->pdo->exec('UPDATE rate_limits SET expires_at = ' . (time() - 1));

        $this->assertTrue(RateLimiter::check('login', 1, 60, '203.0.113.5'));
    }

    public function testStoresHashedKeysInsteadOfRawIdentifiers(): void
    {
        RateLimiter::check('login', 5, 60, '203.0.113.5');

        $stored = $this->pdo->query('SELECT key_hash FROM rate_limits')->fetchColumn();

        $this->assertSame(64, strlen((string) $stored));
        $this->assertStringNotContainsString('203.0.113.5', (string) $stored);
    }
}
