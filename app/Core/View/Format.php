<?php

declare(strict_types=1);

namespace App\Core\View;

use App\Core\Support\{Duration, Time};
use DateTimeZone;

defined('SP_ROOT') || exit;

/** Numbers and times for templates, as $fmt. Times are shown in the panel's time zone (POC §7.3). */
final readonly class Format
{
    public function __construct(private DateTimeZone $zone)
    {
    }

    /** From Unix milliseconds. */
    public function date(int $ms): string
    {
        return Time::fromMs($ms)->setTimezone($this->zone)->format('Y-m-d H:i');
    }

    /** From a UTC time in one of the panel's own tables. */
    public function utc(string $time): string
    {
        return Time::fromUtc($time)->setTimezone($this->zone)->format('Y-m-d H:i');
    }

    public function span(int $ms): string
    {
        return Duration::compact($ms);
    }

    /** How long ago, from Unix milliseconds. */
    public function since(int $ms): string
    {
        return Duration::compact(Time::nowMs() - $ms);
    }

    public function playtime(int $seconds): string
    {
        return Duration::playtime($seconds);
    }

    public function number(int|float $n, int $digits = 0): string
    {
        return number_format($n, $digits);
    }

    /** One decimal, and 0 of nothing is 0, as Ranks shows it. */
    public function percent(int $part, int $whole): string
    {
        return $whole === 0 ? '0%' : round($part * 100 / $whole, 1) . '%';
    }

    public function kd(int $kills, int $deaths): string
    {
        return number_format($deaths === 0 ? $kills : $kills / $deaths, 2);
    }

    public function zone(): string
    {
        return $this->zone->getName();
    }
}
