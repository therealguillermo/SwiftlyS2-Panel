<?php

declare(strict_types=1);

namespace App\Core\Support;

defined('SP_ROOT') || exit;

/** Lengths written the way the plugins write them, so web and game read the same (POC §8). */
final class Duration
{
    /** Admins' Durations.Format: the two largest units that are not zero. 14d, 1d 6h, 1h 30m, 45s. */
    public static function compact(int $milliseconds): string
    {
        $seconds = max(0, intdiv($milliseconds, 1000));
        $parts = [];
        foreach (['d' => 86400, 'h' => 3600, 'm' => 60, 's' => 1] as $unit => $size) {
            if ($seconds >= $size) {
                $parts[] = intdiv($seconds, $size) . $unit;
                $seconds %= $size;
            }
        }

        return $parts === [] ? '0s' : implode(' ', array_slice($parts, 0, 2));
    }

    /**
     * A typed length as the plugins' commands take it: 30m, 12h, 7d, 1d 12h; 0 is permanent. Up to 1000 years, past
     * which the plugins cannot show the end as a date.
     *
     * @return ?int milliseconds; null when it is not a length
     */
    public static function parse(string $text): ?int
    {
        $text = strtolower(trim($text));
        if ($text === '0') {
            return 0;
        }
        if (!preg_match('/^(\d{1,9}\s*[smhdw]\s*)+$/D', $text)) {
            return null;
        }
        preg_match_all('/(\d+)\s*([smhdw])/', $text, $parts, PREG_SET_ORDER);
        $seconds = 0;
        foreach ($parts as [, $count, $unit]) {
            $seconds += (int) $count * ['s' => 1, 'm' => 60, 'h' => 3600, 'd' => 86400, 'w' => 604_800][$unit];
        }

        return $seconds > 0 && $seconds <= 365 * 1000 * 86400 ? $seconds * 1000 : null;
    }

    /** Ranks' PlaytimeFormatter: 4d 5h 30m, 5h 30m or 30m. */
    public static function playtime(int $seconds): string
    {
        $seconds = max(0, $seconds);
        [$days, $hours, $minutes] = [intdiv($seconds, 86400), intdiv($seconds % 86400, 3600), intdiv($seconds % 3600, 60)];

        return match (true) {
            $days > 0 => "{$days}d {$hours}h {$minutes}m",
            $hours > 0 => "{$hours}h {$minutes}m",
            default => "{$minutes}m",
        };
    }
}
