<?php

declare(strict_types=1);

namespace App\Core\Access;

defined('SP_ROOT') || exit;

/**
 * SwiftlyS2's own rule since 1.4.14 (PermissionManager.IsEqual, read at 1.5.2): an exact key, a key ending in .*
 * granting its prefix and everything below it, or *. Upper and lower case are the same.
 */
final class Permissions
{
    public static function matches(string $granted, string $wanted): bool
    {
        if ($granted === '*' || strcasecmp($granted, $wanted) === 0) {
            return true;
        }
        if (!str_ends_with($granted, '.*')) {
            return false;
        }
        $prefix = substr($granted, 0, -2);

        return strcasecmp($prefix, $wanted) === 0 || strncasecmp("$prefix.", $wanted, strlen($prefix) + 1) === 0;
    }

    /** @param iterable<string> $granted */
    public static function any(iterable $granted, string $wanted): bool
    {
        foreach ($granted as $permission) {
            if (self::matches($permission, $wanted)) {
                return true;
            }
        }

        return false;
    }

    public static function isValid(string $permission): bool
    {
        return strlen($permission) <= 128 && preg_match('/^(\*|[A-Za-z0-9_-]+(\.[A-Za-z0-9_-]+)*(\.\*)?)$/D', $permission) === 1;
    }
}
