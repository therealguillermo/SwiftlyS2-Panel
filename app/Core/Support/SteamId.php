<?php

declare(strict_types=1);

namespace App\Core\Support;

defined('SP_ROOT') || exit;

/** Individual accounts only. A SteamID64 stays a string from end to end (POC §7.3); PHP's integers are 64-bit. */
final class SteamId
{
    private const int BASE = 76561197960265728;

    /** Reads a SteamID64, STEAM_0:X:Y or [U:1:Z]; null for anything else. */
    public static function parse(string $value): ?string
    {
        $value = trim($value);
        if (preg_match('/^\d{17}$/D', $value)) {
            return self::isValid($value) ? $value : null;
        }
        if (preg_match('/^STEAM_[01]:([01]):(\d{1,10})$/Di', $value, $m)) {
            return self::fromAccountId((int) $m[2] * 2 + (int) $m[1]);
        }
        if (preg_match('/^\[?U:1:(\d{1,10})\]?$/Di', $value, $m)) {
            return self::fromAccountId((int) $m[1]);
        }

        return null;
    }

    public static function isValid(string $steamId): bool
    {
        return preg_match('/^\d{17}$/D', $steamId) === 1 && self::inRange((int) $steamId - self::BASE);
    }

    /** The 32-bit id VIPCore stores in vip_users.account_id. */
    public static function accountId(string $steamId): int
    {
        return (int) $steamId - self::BASE;
    }

    public static function fromAccountId(int $accountId): ?string
    {
        return self::inRange($accountId) ? (string) (self::BASE + $accountId) : null;
    }

    public static function steam2(string $steamId): string
    {
        $id = self::accountId($steamId);

        return 'STEAM_0:' . ($id % 2) . ':' . intdiv($id, 2);
    }

    public static function steam3(string $steamId): string
    {
        return '[U:1:' . self::accountId($steamId) . ']';
    }

    private static function inRange(int $accountId): bool
    {
        return $accountId > 0 && $accountId <= 0xFFFFFFFF;
    }
}
