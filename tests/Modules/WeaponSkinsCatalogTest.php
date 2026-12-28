<?php

declare(strict_types=1);

namespace Tests\Modules;

use App\Core\I18n\Refusal;
use App\Core\Support\HttpClient;
use Modules\WeaponSkins\Catalog;
use PHPUnit\Framework\TestCase;

final class WeaponSkinsCatalogTest extends TestCase
{
    private string $folder;

    protected function setUp(): void
    {
        $this->folder = sys_get_temp_dir() . '/sp-catalog-' . bin2hex(random_bytes(6));
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), glob("$this->folder/*") ?: []);
        is_dir($this->folder) && rmdir($this->folder);
    }

    /** @param list<array<string, mixed>>|string $list */
    private function import(string $kind, array|string $list): Catalog
    {
        $http = new class (is_string($list) ? $list : json_encode($list, JSON_THROW_ON_ERROR)) extends HttpClient {
            public string $asked = '';

            public function __construct(private readonly string $answer)
            {
            }

            public function fetch(string $url, array $form = [], int $timeout = 10): string
            {
                $this->asked = $url;

                return $this->answer;
            }
        };
        $catalog = new Catalog($this->folder);
        $catalog->import($kind, $http, 'https://example.com/en/');
        self::assertSame('https://example.com/en/' . Catalog::KINDS[$kind], $http->asked);

        return new Catalog($this->folder); // reads what was stored
    }

    /** @return array<string, mixed> */
    private static function weapon(int $def, string $class, string $name): array
    {
        return ['id' => "base_weapon-$class", 'def_index' => $def, 'name' => $name, 'image' => null];
    }

    /** @return array<string, mixed> */
    private static function finish(int $def, ?string $paint, string $name, string $color): array
    {
        return [
            'weapon' => ['weapon_id' => $def],
            'paint_index' => $paint,
            'pattern' => $paint === null ? null : ['name' => $name],
            'min_float' => $paint === null ? null : 0.06,
            'max_float' => 0.8,
            'rarity' => ['color' => $color],
            'image' => 'https://example.com/a.png',
        ];
    }

    public function testKeepsWhatThePluginCanWear(): void
    {
        $this->import(
            'weapons',
            [
                self::weapon(7, 'weapon_ak47', 'AK-47'),
                self::weapon(43, 'weapon_flashbang', 'Flashbang'),
                self::weapon(507, 'weapon_knife_karambit', 'Karambit'),
                self::weapon(4725, 'studded_brokenfang_gloves', 'Broken Fang Gloves'),
                self::weapon(5030, 'sporty_gloves', 'Sport Gloves'),
            ],
        );
        $catalog = $this->import(
            'finishes',
            [
                self::finish(7, '282', 'Redline', '#d32ce6'),
                self::finish(7, '180', 'Fire Serpent', '#eb4b4b'),
                self::finish(507, null, '', '#eb4b4b'),
                self::finish(4725, '10085', 'Jade', '#eb4b4b'),
                self::finish(5030, '10037', 'Pandora', '#eb4b4b'),
            ],
        );

        self::assertSame(
            [[7], [507], [5030]],
            [array_keys($catalog->items('weapons')), array_keys($catalog->items('knives')), array_keys($catalog->items('gloves'))],
        );
        self::assertSame(['weapon_ak47', 'rifles'], [$catalog->item(7)['class'] ?? null, $catalog->item(7)['category'] ?? null]);
        self::assertSame([180, 282], array_keys($catalog->finishes(7)), 'The rarest comes first');
        $vanilla = $catalog->finishes(507)[0];
        self::assertSame(['Vanilla', 6], [$vanilla['name'], $vanilla['rarity']]);
        self::assertEqualsWithDelta([0, 0.8, 0.06], [$vanilla['min'], $vanilla['max'], $catalog->finishes(7)[282]['min']], 1e-9);
        self::assertNull($catalog->item(43), 'A grenade has no finishes');
        self::assertNull($catalog->item(4725), 'The plugin does not take it for gloves');
    }

    public function testMusicPinsAndGraffitiAreListedOnce(): void
    {
        $item = static fn (string $id, int $def, string $name, array $more = []): array => [
            'id' => $id,
            'def_index' => (string) $def,
            'name' => $name,
            'image' => "https://example.com/$id.png",
        ] + $more;
        $music = $this->import(
            'music',
            [
                $item('music_kit-3', 3, 'Music Kit | Crimson Assault'),
                $item('music_kit-3_st', 3, 'StatTrak™ Music Kit | Crimson Assault'),
                $item('music_kit-39_st', 39, 'StatTrak™ Music Kit | The 8-Bit Kit'),
            ],
        );
        self::assertSame(
            [[3, 'https://example.com/music_kit-3.png'], [39, 'https://example.com/music_kit-39_st.png']],
            array_map(static fn (array $m): array => [$m['id'], $m['image']], array_values($music->all('music'))),
        );

        $pins = $this->import(
            'pins',
            [
                $item('a', 874, 'Five Year Coin', ['type' => 'Coin']),
                $item('b', 6101, 'Dust II Pin', ['type' => 'Pin']),
                $item('c', 6001, 'Genuine Dust II Pin', ['type' => 'Pin', 'genuine' => true]),
                $item('d', 4682, 'Civil Protection Pin', ['type' => 'Pin']),
            ],
        );
        self::assertSame(
            [4682 => 'Civil Protection Pin', 6001 => 'Dust II Pin'],
            array_map(static fn (array $p): string => $p['name'], $pins->all('pins')),
        );

        $tint = static fn (string $name, string $hex): array => ['tint' => ['name' => $name, 'hex_color' => $hex]];
        $graffiti = $this->import(
            'graffiti',
            [
                $item('graffiti-1697_1', 1697, 'Sealed Graffiti | X-Axes (Brick Red)', $tint('Brick Red', '#874444')),
                $item('graffiti-1697_2', 1697, 'Sealed Graffiti | X-Axes (Blood Red)', $tint('Blood Red', 'red;}')),
                $item('graffiti-200', 200, 'Sealed Graffiti | Fnatic', ['tint' => null]),
            ],
        );
        self::assertSame([200 => 'Fnatic', 1697 => 'X-Axes'], array_map(static fn (array $g): string => $g['name'], $graffiti->all('graffiti')));
        self::assertSame(
            [1 => '#874444', 2 => '#ffffff'],
            array_map(static fn (array $t): string => $t['hex'], $graffiti->all('graffiti')[1697]['tints'] ?? []),
        );
    }

    public function testSearchFindsEveryWordNewestFirst(): void
    {
        $sticker = static fn (int $id, string $name): array => [
            'id' => "sticker-$id",
            'def_index' => (string) $id,
            'name' => "Sticker | $name",
            'image' => null,
        ];
        $catalog = $this->import('stickers', [$sticker(1, 'Shooter'), $sticker(5, 'Crown (Foil)'), $sticker(9, 'Foil Crown II')]);
        self::assertSame([9, 5], array_column($catalog->search('stickers', ' crown FOIL', 10), 'id'));
        self::assertSame([9], array_column($catalog->search('stickers', '', 1), 'id'));
    }

    public function testABrokenDownloadLeavesTheOldList(): void
    {
        $this->import('charms', [['id' => 'keychain-1', 'def_index' => '1', 'name' => 'Charm | Lil Ava', 'image' => null]]);
        foreach (['<html>', '[]', '[{"id":"x"}]', '[{"id":"keychain-2","def_index":"2","name":"Charm | Cut'] as $answer) {
            try {
                $this->import('charms', $answer);
                self::fail("Not a catalog: $answer");
            } catch (Refusal) {
                self::assertSame([1], array_keys((new Catalog($this->folder))->all('charms')));
            }
        }
        self::assertCount(1, glob("$this->folder/*") ?: [], 'Nothing half-written stays behind');
    }
}
