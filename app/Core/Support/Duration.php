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
