<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Core\Support\{Duration, Ip};
use App\Core\View\Format;
use DateTimeZone;
use PHPUnit\Framework\TestCase;

/** The parity cases of POC §18: the panel must write these the way the plugins do. */
final class DurationTest extends TestCase
{
    public function testSpansReadAsAdminsWritesThem(): void
    {
        $day = 86_400_000;
        foreach ([[14 * $day, '14d'], [$day + 21_600_000, '1d 6h'], [5_400_000, '1h 30m'], [45_999, '45s'], [$day + 5_000, '1d 5s'], [999, '0s'], [-5, '0s']] as [$ms, $text]) {
            self::assertSame($text, Duration::compact($ms));
        }
    }

    public function testALengthIsTypedAsInTheGame(): void
    {
        foreach ([['0', 0], ['30m', 1_800_000], [' 1D 12h ', 129_600_000], ['1d12h', 129_600_000], ['2w', 1_209_600_000], ['365000d', 31_536_000_000_000]] as [$text, $ms]) {
            self::assertSame($ms, Duration::parse($text), $text);
        }
        foreach (['', '30', '0m', '-5m', '1y', 'm', '365001d', '1.5h', "30m\n1"] as $text) {
            self::assertNull(Duration::parse($text), $text);
        }
    }

    public function testPlaytimeReadsAsRanksWritesIt(): void
    {
        foreach ([[363_000 + 1_800, '4d 5h 20m'], [19_800, '5h 30m'], [1_859, '30m'], [0, '0m'], [86_400, '1d 0h 0m']] as [$seconds, $text]) {
            self::assertSame($text, Duration::playtime($seconds));
        }
    }

    public function testRatiosAreSafeOnNothing(): void
    {
        $fmt = new Format(new DateTimeZone('Europe/Vilnius'));
        self::assertSame(['0%', '33.3%', '50%'], [$fmt->percent(3, 0), $fmt->percent(1, 3), $fmt->percent(1, 2)]);
        self::assertSame(['7.00', '1.33'], [$fmt->kd(7, 0), $fmt->kd(4, 3)]);
        self::assertSame('2027-01-01 02:00', $fmt->date(1_798_761_600_000));
    }

    public function testAnAddressIsTakenWithoutItsPort(): void
    {
        self::assertSame(
            ['1.2.3.4', '1.2.3.4', '::1', '::1'],
            [Ip::parse(' 1.2.3.4 '), Ip::parse('1.2.3.4:27005'), Ip::parse('::1'), Ip::parse('[::1]:27005')],
        );
        self::assertSame([null, null, null], [Ip::parse('1.2.3'), Ip::parse('76561198000000001'), Ip::parse('')]);
    }

    public function testAMaskedAddressKeepsOnlyItsNetwork(): void
    {
        self::assertSame(
            ['88.106.x.x', '2001:db8:x', '', 'x'],
            [Ip::mask('88.106.12.9'), Ip::mask('2001:db8:1::9'), Ip::mask(''), Ip::mask('localhost')],
        );
    }
}
