<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Role-based access control (RBAC).
 *
 * A single, flat role check: the user's role from the session must be listed
 * in the route's `roles` array. Roles are not hierarchical.
 *
 * Usage:
 *   if (Authorization::hasAnyRole(['admin', 'editor'])) { ... }
 */
final class Authorization
{
    /**
     * Returns the current user's role from the session.
     */
    public static function currentRole(): string
    {
        return $_SESSION['role'] ?? 'guest';
    }

    /**
     * Checks if the current user's role is one of the given roles.
     *
     * @param array<string> $allowedRoles List of allowed role names.
     */
    public static function hasAnyRole(array $allowedRoles): bool
    {
        return in_array(self::currentRole(), $allowedRoles, true);
    }
}
