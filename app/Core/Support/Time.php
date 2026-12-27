<?php

declare(strict_types=1);

namespace App\Core\Support;

use DateTimeImmutable;
use DateTimeZone;

defined('SP_ROOT') || exit;

/**
 * Every source states its unit; nothing here guesses one (POC §7.3). Admins stores Unix milliseconds, VIPCore and
 * ShopCore Unix seconds, Ranks and the panel's own tables UTC DATETIMEs.
 */
final class Time
{
    /** Now, as the panel's tables store it. */
    public static function now(int $offsetSeconds = 0): string
    {
        return gmdate('Y-m-d H:i:s', time() + $offsetSeconds);
    }

    public static function nowMs(): int
    {
        return (int) floor(microtime(true) * 1000);
    }

    public static function fromMs(int $milliseconds): DateTimeImmutable
    {
        return self::fromSeconds(intdiv($milliseconds, 1000));
    }

    public static function fromSeconds(int $seconds): DateTimeImmutable
    {
        return (new DateTimeImmutable('@' . $seconds))->setTimezone(new DateTimeZone('UTC'));
    }

    public static function fromUtc(string $datetime): DateTimeImmutable
    {
        return new DateTimeImmutable($datetime, new DateTimeZone('UTC'));
    }
}
