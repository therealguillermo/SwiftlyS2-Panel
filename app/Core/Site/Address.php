<?php

declare(strict_types=1);

namespace App\Core\Site;

use App\Core\Http\Router;

defined('SP_ROOT') || exit;

/** Where the owner's links and buttons may lead: another site, a game server, or a page of this one. */
final class Address
{
    public const int LENGTH = 255;

    /** Everything else is refused, javascript: above all. A backslash counts as a slash in browsers. */
    public static function isAllowed(string $address): bool
    {
        return strlen($address) <= self::LENGTH && preg_match(
            '#^(?:https?://[^\s\\\\/]|mailto:[^\s]|steam://[^\s]|/(?![/\\\\]))[^\s\\\\]*$#Di',
            $address,
        ) === 1;
    }

    /** "/shop" is a page of the panel, wherever that is installed. */
    public static function url(string $address, Router $router): string
    {
        if (!str_starts_with($address, '/')) {
            return $address;
        }
        [$path, $query] = explode('?', $address, 2) + [1 => ''];
        parse_str($query, $given);
        $values = [];
        foreach ($given as $key => $value) {
            if (is_string($value)) {
                $values[(string) $key] = $value;
            }
        }

        return $router->path($path, $values);
    }

    public static function isElsewhere(string $address): bool
    {
        return preg_match('#^https?://#i', $address) === 1;
    }
}
