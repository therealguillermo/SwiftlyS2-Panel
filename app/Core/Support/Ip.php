<?php

declare(strict_types=1);

namespace App\Core\Support;

defined('SP_ROOT') || exit;

final class Ip
{
    /** An address as Admins stores it, without the port of 1.2.3.4:27005 or [::1]:27005; null when it is none. */
    public static function parse(string $value): ?string
    {
        $value = trim($value);
        if (preg_match('/^\[([0-9A-Fa-f:.]+)\](:\d{1,5})?$/D', $value, $m) || preg_match('/^([0-9.]+):\d{1,5}$/D', $value, $m)) {
            $value = $m[1];
        }

        return filter_var($value, FILTER_VALIDATE_IP) === false ? null : $value;
    }

    /** For staff without admins.ip.view: 88.106.x.x, or the first two groups of an IPv6 address (POC §15). */
    public static function mask(string $ip): string
    {
        if (preg_match('/^(\d+\.\d+)\.\d+\.\d+$/D', $ip, $m)) {
            return "$m[1].x.x";
        }

        return str_contains($ip, ':') ? implode(':', array_slice(explode(':', $ip), 0, 2)) . ':x' : ($ip === '' ? '' : 'x');
    }
}
