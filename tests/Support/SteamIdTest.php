<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Core\Support\SteamId;
use PHPUnit\Framework\TestCase;

final class SteamIdTest extends TestCase
{
    public function testConvertsBetweenEveryForm(): void
    {
        $id = '76561197960287930';
        self::assertSame('STEAM_0:0:11101', SteamId::steam2($id));
        self::assertSame('[U:1:22202]', SteamId::steam3($id));
        foreach ([$id, 'STEAM_0:0:11101', 'STEAM_1:0:11101', '[U:1:22202]', ' U:1:22202 '] as $form) {
            self::assertSame($id, SteamId::parse($form), $form);
        }
    }

    public function testRefusesWhatIsNotAPlayer(): void
    {
        foreach (['', '0', '76561197960265728', '99999999999999999', 'kebab', '[U:1:0]', '[U:1:9999999999]', "76561197960287930'"] as $bad) {
            self::assertNull(SteamId::parse($bad), $bad);
        }
    }
}
