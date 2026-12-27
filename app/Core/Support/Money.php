<?php

declare(strict_types=1);

namespace App\Core\Support;

defined('SP_ROOT') || exit;

/** Credits are counted in hundredths, as integers, and kept by plugins as DECIMAL(18,2) or alike. */
final class Money
{
    /** Ten billion is far past any shop and far below what the column and a float hold exactly. */
    private const int MAX = 1_000_000_000_000;

    /** Above zero with at most two decimals, or null. */
    public static function parse(string $text): ?int
    {
        if (preg_match('/^(\d{1,11})(?:\.(\d{1,2}))?$/D', trim($text), $m) !== 1) {
            return null;
        }
        $hundredths = (int) $m[1] * 100 + (int) str_pad($m[2] ?? '', 2, '0');

        return $hundredths > 0 && $hundredths <= self::MAX ? $hundredths : null;
    }

    public static function read(mixed $column): int
    {
        return is_numeric($column) ? (int) round((float) $column * 100) : 0;
    }

    public static function sql(int $hundredths): string
    {
        return sprintf('%s%d.%02d', $hundredths < 0 ? '-' : '', intdiv(abs($hundredths), 100), abs($hundredths) % 100);
    }

    /** 1,250 or 12.50 */
    public static function format(int $hundredths): string
    {
        return number_format($hundredths / 100, $hundredths % 100 === 0 ? 0 : 2);
    }
}
