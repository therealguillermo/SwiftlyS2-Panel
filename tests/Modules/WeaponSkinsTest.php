<?php

declare(strict_types=1);

namespace Tests\Modules;

use App\Core\Module\ModuleSettings;
use InvalidArgumentException;
use Modules\WeaponSkins\{Catalog, ItemPermissions, Loadout, Skin, SkinChange};
use PHPUnit\Framework\Attributes\DataProvider;

final class WeaponSkinsTest extends PluginTestCase
{
    private const string PLAYER = '76561198000000001';
    private const string OTHER = '76561198000000002';
    private const int AK = 7;
    private const int KARAMBIT = 507;
    private const string STICKER = '5;1337;0;0;0;1;0';

    private string $folder = '';

    protected function tearDown(): void
    {
        if ($this->folder !== '') {
            array_map(unlink(...), glob("$this->folder/*") ?: []);
            rmdir($this->folder);
        }
        parent::tearDown();
    }

    private function settings(string $uri): ModuleSettings
    {
        return $this->pluginModule($uri, 'weaponskins', 'weaponskins', 'weaponskins');
    }

    /** With two finishes of the AK-47 and the Karambit, sticker 5 and charm 3. */
    private function catalog(): Catalog
    {
        $this->folder = sys_get_temp_dir() . '/sp-skins-' . bin2hex(random_bytes(6));
        mkdir($this->folder);
        $lists = [
            'finishes' => [self::AK => [282 => [], 180 => []], self::KARAMBIT => [0 => [], 38 => []]],
            'stickers' => [5 => []],
            'charms' => [3 => []],
        ];
        foreach ($lists as $kind => $list) {
            file_put_contents("$this->folder/$kind.json", json_encode($list, JSON_THROW_ON_ERROR | JSON_FORCE_OBJECT));
        }

        return new Catalog($this->folder);
    }

    /** @param array<string, mixed> $with */
    private static function change(array $with = []): SkinChange
    {
        return new SkinChange(...$with + [
            'paint' => 282,
            'wear' => '0,25',
            'seed' => '661',
            'nametag' => ' Rosie ',
            'isStatTrak' => true,
            'kills' => '10',
            'killsShown' => '0',
            'stickers' => [5, 0, 0, 0, 0, 0],
            'charm' => 3,
        ]);
    }

    #[DataProvider('databases')]
    public function testAWeaponIsWrittenAsThePluginWritesIt(string $uri): void
    {
        $settings = $this->settings($uri);
        $loadout = new Loadout($settings);
        $skin = self::change()->on(new Skin(self::AK), static fn (): bool => true, $this->catalog());
        $loadout->wear(self::PLAYER, [Loadout::T => $skin, Loadout::CT => $skin], 'weapon_ak47', true);
        $loadout->wear(self::OTHER, [Loadout::T => new Skin(self::AK, 180)], 'weapon_ak47', false);

        $db = $settings->connection('weaponskins');
        $rows = $db->all("SELECT * FROM wp_player_skins WHERE steamid = '" . self::PLAYER . "' ORDER BY weapon_team");
        self::assertCount(2, $rows);
        self::assertSame(
            ['282', '661', 'Rosie', '1', '10', self::STICKER, '0;0;0;0;0;0;0', '3;0;0;0;0'],
            array_map(
                strval(...),
                [
                    $rows[0]['weapon_paint_id'],
                    $rows[0]['weapon_seed'],
                    $rows[0]['weapon_nametag'],
                    $rows[0]['weapon_stattrak'],
                    $rows[0]['weapon_stattrak_count'],
                    $rows[0]['weapon_sticker_0'],
                    $rows[0]['weapon_sticker_5'],
                    $rows[0]['weapon_keychain'],
                ],
            ),
        );
        self::assertEqualsWithDelta(0.25, (float) $rows[0]['weapon_wear'], 1e-6);
        self::assertNull(
            $db->value("SELECT weapon_nametag FROM wp_player_skins WHERE steamid = '" . self::OTHER . "'"),
            'No tag is NULL, as in the plugin',
        );
        self::assertEquals($skin, $loadout->skins(self::PLAYER, Loadout::CT)[self::AK]);

        $loadout->takeOff(self::PLAYER, [Loadout::T], self::AK, 'weapon_ak47');
        self::assertSame([], $loadout->skins(self::PLAYER, Loadout::T));
        self::assertCount(1, $loadout->skins(self::PLAYER, Loadout::CT));
        self::assertCount(1, $loadout->skins(self::OTHER, Loadout::T));
    }

    #[DataProvider('databases')]
    public function testKillsCountedMeanwhileAreKept(string $uri): void
    {
        $settings = $this->settings($uri);
        $loadout = new Loadout($settings);
        $loadout->wear(self::PLAYER, [Loadout::T => new Skin(self::AK, 282, isStatTrak: true, kills: 10)], 'weapon_ak47', true);
        $change = self::change(['kills' => '10', 'killsShown' => '10', 'paint' => 180]);
        $skin = $change->on($loadout->skins(self::PLAYER, Loadout::T)[self::AK], static fn (): bool => true, $this->catalog());
        $settings->connection('weaponskins')->execute('UPDATE wp_player_skins SET weapon_stattrak_count = 12');
        $loadout->wear(self::PLAYER, [Loadout::T => $skin], 'weapon_ak47', $change->kills !== null);

        $saved = $loadout->skins(self::PLAYER, Loadout::T)[self::AK];
        self::assertSame([180, 12], [$saved->paint, $saved->kills]);
    }

    #[DataProvider('databases')]
    public function testAKnifeAlwaysHasASkinRowAndKeepsItWhenTakenOff(string $uri): void
    {
        $loadout = new Loadout($this->settings($uri));
        $loadout->wear(self::PLAYER, [Loadout::CT => new Skin(self::KARAMBIT)], 'weapon_knife_karambit', false);
        self::assertSame('weapon_knife_karambit', $loadout->knife(self::PLAYER, Loadout::CT));
        self::assertNull($loadout->knife(self::PLAYER, Loadout::T));
        self::assertSame(0, $loadout->skins(self::PLAYER, Loadout::CT)[self::KARAMBIT]->paint);

        $loadout->takeOff(self::PLAYER, [Loadout::CT], 500, 'weapon_bayonet');
        self::assertSame('weapon_knife_karambit', $loadout->knife(self::PLAYER, Loadout::CT), 'Another knife is not taken off');
        $loadout->takeOff(self::PLAYER, [Loadout::CT], self::KARAMBIT, 'weapon_knife_karambit');
        self::assertNull($loadout->knife(self::PLAYER, Loadout::CT));
        self::assertCount(1, $loadout->skins(self::PLAYER, Loadout::CT));

        $loadout->wear(self::PLAYER, [Loadout::T => new Skin(5030, 10037)], 'sporty_gloves', false);
        self::assertSame(5030, $loadout->gloves(self::PLAYER, Loadout::T));
    }

    #[DataProvider('databases')]
    public function testAgentsMusicPinsGraffitiAndPatches(string $uri): void
    {
        $settings = $this->settings($uri);
        $db = $settings->connection('weaponskins');
        $teams = static fn (string $table): array => array_map(
            intval(...),
            array_column($db->all("SELECT weapon_team FROM $table WHERE steamid = '" . self::PLAYER . "' ORDER BY weapon_team"), 'weapon_team'),
        );
        $loadout = new Loadout($settings);

        $loadout->setAgent(self::PLAYER, Loadout::T, 4613);
        $loadout->setAgent(self::PLAYER, Loadout::CT, 5601);
        $loadout->setAgent(self::PLAYER, Loadout::T, null);
        self::assertSame([null, 5601], [$loadout->agent(self::PLAYER, Loadout::T), $loadout->agent(self::PLAYER, Loadout::CT)]);

        $db->insert('wp_player_music', ['steamid' => self::PLAYER, 'weapon_team' => 3, 'music_id' => 1]); // as WeaponPaints left it
        $loadout->setMusic(self::PLAYER, 28);
        self::assertSame([[0, 1], 28], [$teams('wp_player_music'), $loadout->music(self::PLAYER)]);
        $loadout->setPin(self::PLAYER, 6001);
        self::assertSame([[2, 3], 6001], [$teams('wp_player_pins'), $loadout->pin(self::PLAYER)]);
        $loadout->setPin(self::PLAYER, null);
        self::assertNull($loadout->pin(self::PLAYER));

        $loadout->setGraffiti(self::PLAYER, 1697, 3);
        $loadout->setGraffiti(self::PLAYER, 200);
        self::assertSame([200, 0], $loadout->graffiti(self::PLAYER));

        $loadout->setPatches(self::PLAYER, Loadout::T, [1 => 4550, 4 => 4551]);
        $loadout->setPatches(self::PLAYER, Loadout::T, [1 => 4560, 4 => 0]);
        self::assertSame([1 => 4560], $loadout->patches(self::PLAYER, Loadout::T));
        self::assertSame([], $loadout->patches(self::PLAYER, Loadout::CT));
    }

    public function testWhatIsLockedKeepsItsValue(): void
    {
        $now = new Skin(self::AK, 180, 0.5, 7, 'Old', false, 3, ['9;0;0.1;0.2;0.3;1;45', ...array_fill(0, 5, '0;0;0;0;0;0;0')], '8;1;2;3;4');
        $catalog = $this->catalog();
        self::assertEquals(
            new Skin(self::AK, 282, 0.5, 7, 'Old', false, 3, $now->stickers, $now->charm),
            self::change()->on($now, static fn (): bool => false, $catalog),
        );

        $kept = self::change(['stickers' => [9, 5], 'charm' => 8])->on($now, static fn (): bool => true, $catalog);
        self::assertSame(
            [$now->stickers[0], self::STICKER, '8;1;2;3;4'],
            [$kept->stickers[0], $kept->stickers[1], $kept->charm],
            'The same sticker stays where it was moved to in game',
        );
        self::assertSame($now->stickers, self::change(['stickers' => [], 'charm' => null])->on($now, static fn (): bool => true, $catalog)->stickers);

        $gloves = self::change(['paint' => 0])->on(new Skin(5030), static fn (): bool => true, $catalog);
        self::assertSame(
            ['', false, 0, 0],
            [$gloves->nametag, $gloves->isStatTrak, $gloves->charmId(), $gloves->stickerIds()[0]],
            'Gloves have none of these',
        );
    }

    /** @return iterable<string, array{array<string, mixed>, string}> */
    public static function refused(): iterable
    {
        yield 'wear above 1' => [['wear' => '1.01'], 'weaponskins.error.wear'];
        yield 'wear that is no number' => [['wear' => ''], 'weaponskins.error.wear'];
        yield 'seed' => [['seed' => '1000'], 'weaponskins.error.seed'];
        yield 'long tag' => [['nametag' => str_repeat('ä', 33)], 'weaponskins.error.nametag'];
        yield 'tag with emoji' => [['nametag' => 'Rosie 🌹'], 'weaponskins.error.emoji'];
        yield 'tag that is not UTF-8' => [['nametag' => "\xff"], 'weaponskins.error.nametag'];
        yield 'kills' => [['kills' => '-1'], 'weaponskins.error.kills'];
        yield 'finish of another weapon' => [['paint' => 38], 'weaponskins.error.finish'];
        yield 'sticker' => [['stickers' => [6]], 'weaponskins.error.stickers'];
        yield 'charm' => [['charm' => 4], 'weaponskins.error.charms'];
    }

    /** @param array<string, mixed> $with */
    #[DataProvider('refused')]
    public function testWhatTheGameDoesNotHaveIsRefused(array $with, string $error): void
    {
        $this->expectExceptionObject(new InvalidArgumentException($error));
        self::change($with)->on(new Skin(self::AK), static fn (): bool => true, $this->catalog());
    }

    public function testItemPermissionsFollowThePluginsConfig(): void
    {
        $new = ItemPermissions::fromConfig(['Main' => ['StorageBackend' => 'inherit', 'SyncFromDatabaseWhenPlayerJoin' => true, 'ItemPermissions' => [
            'KnifeSkins' => ['Enabled' => true, 'Permission' => 'vip.knives'], 'Stickers' => ['Enabled' => false, 'Permission' => ''], 'wear' => ['permission' => 'vip'], 'Seed' => ['Enabled' => true, 'Permission' => 5],
        ]]]);
        self::assertSame(
            [true, true, false],
            [$new->allows('KnifeSkins', ['vip.*']), $new->allows('WeaponSkins', []), $new->allows('KnifeSkins', ['vip'])],
        );
        self::assertFalse($new->allows('Stickers', ['*']), 'Switched off is off for everyone');
        self::assertSame([false, true], [$new->allows('Wear', []), $new->syncsOnJoin]);
        self::assertFalse($new->allows('Seed', ['*']), 'What cannot be read locks');
        self::assertCount(1, $new->problems);

        $old = ItemPermissions::fromConfig(['ItemPermissions' => ['Agents' => 'vip', 'Pins' => '']]);
        self::assertSame(
            [false, true, true, []],
            [$old->allows('Agents', []), $old->allows('Agents', ['vip']), $old->allows('Pins', []), $old->problems],
        );
        self::assertSame([true, []], [ItemPermissions::fromConfig([])->allows('Agents', []), ItemPermissions::fromConfig([])->problems]);
        self::assertCount(2, ItemPermissions::fromConfig(['Main' => ['StorageBackend' => 'sqlite']])->problems);
    }

    public function testARowThatWouldStopThePluginIsNotKept(): void
    {
        $row = ['weapon_defindex' => 7, 'weapon_sticker_0' => '5;1', 'weapon_keychain' => ''] + (new Skin(self::AK))->row();
        self::assertSame(['0;0;0;0;0;0;0', '0;0;0;0;0'], [Skin::fromRow($row)->stickers[0], Skin::fromRow($row)->charm]);
    }
}
