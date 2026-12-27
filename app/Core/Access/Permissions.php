<?php

declare(strict_types=1);

namespace App\Core\Access;

defined('SP_ROOT') || exit;

/** SwiftlyS2's own rule: an exact key, a key ending in .* granting everything below that prefix, or *. */
final class Permissions
{
    public static function matches(string $granted, string $wanted): bool
    {
        return $granted === '*'
            || $granted === $wanted
            || (str_ends_with($granted, '.*') && str_starts_with($wanted, substr($granted, 0, -1)));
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
