<?php

declare(strict_types=1);

namespace App\Core\Support;

defined('SP_ROOT') || exit;

final class Ip
{
    /** For staff without admins.ip.view: 88.106.x.x, or the first two groups of an IPv6 address (POC §15). */
    public static function mask(string $ip): string
    {
        if (preg_match('/^(\d+\.\d+)\.\d+\.\d+$/D', $ip, $m)) {
            return "$m[1].x.x";
        }

        return str_contains($ip, ':') ? implode(':', array_slice(explode(':', $ip), 0, 2)) . ':x' : ($ip === '' ? '' : 'x');
    }
}
