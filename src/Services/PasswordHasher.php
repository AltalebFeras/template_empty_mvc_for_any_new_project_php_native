<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

/**
 * Secure password hashing using Argon2id.
 *
 * Argon2id is the recommended algorithm (OWASP, NIST) because it combines
 * resistance to both GPU-based (Argon2d) and side-channel (Argon2i) attacks.
 *
 * Usage:
 *   $hash = PasswordHasher::hash($plainPassword);
 *   if (PasswordHasher::verify($plainPassword, $storedHash)) { ... }
 *   if (PasswordHasher::needsRehash($storedHash)) { rehash... }
 */
final class PasswordHasher
{
    /**
     * Cost parameters — tuned to the OWASP recommended minimum for Argon2id
     * (19 MiB memory, 2 iterations, 1 lane). Roughly 30 ms per hash on a modern CPU.
     *
     * - memory_cost: KiB of memory to use (19 MiB)
     * - time_cost:   number of iterations (2)
     * - threads:     degree of parallelism (1)
     */
    private const OPTIONS = [
        'memory_cost' => 19456,  // 19 MiB
        'time_cost'   => 2,
        'threads'     => 1,
    ];

    /**
     * Dummy hash with the same cost as OPTIONS. Verifying against it keeps login timing
     * the same whether or not the email exists, which prevents user enumeration.
     */
    public const DUMMY_HASH = '$argon2id$v=19$m=19456,t=2,p=1$MlBINkFQRkN1bjhVMW1FWA$hik/e2TUrMUDMozwwhgAnsempqo2HVt38PESOYdlKoY';

    /**
     * Hashes a plaintext password using Argon2id.
     *
     * @param string $password Plaintext password.
     * @return string The hashed password string.
     * @throws RuntimeException If hashing fails.
     */
    public static function hash(string $password): string
    {
        return password_hash($password, PASSWORD_ARGON2ID, self::OPTIONS);
    }

    /**
     * Verifies a plaintext password against a stored hash.
     *
     * Uses PHP's built-in constant-time comparison to prevent
     * timing side-channel attacks.
     *
     * @param string $password Plaintext password to verify.
     * @param string $hash     Stored hash to verify against.
     * @return bool True if the password matches the hash.
     */
    public static function verify(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    /**
     * Checks if a stored hash needs to be rehashed.
     *
     * Returns true if the hash was created with an older algorithm or
     * weaker cost parameters than currently configured. Use after
     * successful login to transparently upgrade stored hashes.
     *
     * @param string $hash Stored hash to check.
     * @return bool True if the hash should be regenerated.
     */
    public static function needsRehash(string $hash): bool
    {
        return password_needs_rehash($hash, PASSWORD_ARGON2ID, self::OPTIONS);
    }
}
