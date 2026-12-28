<?php

declare(strict_types=1);

namespace Modules\WeaponSkins;

use App\Core\I18n\{Phrase, Refusal};
use App\Core\Support\{HttpClient, JsonList};
use InvalidArgumentException;
use RuntimeException;

defined('SP_ROOT') || exit;

/**
 * Names, images and rarities of the game's items (POC §8.3). A website has no game files, so staff download them from
 * ByMykel/CSGO-API, one list per request, and only what the pages show is kept in storage/cache/catalog.
 *
 * @phpstan-type Item array{id: int, name: string, rarity: int, image: string, class?: string, category?: string, team?: int, tints?: array<int, array{name: string, hex: string, image: string}>}
 * @phpstan-type Finish array{paint: int, name: string, phase: string, rarity: int, min: float, max: float, image: string}
 */
final class Catalog
{
    /** kind => the source's file */
    public const array KINDS = [
        'weapons' => 'base_weapons.json', 'finishes' => 'skins.json', 'stickers' => 'stickers.json', 'charms' => 'keychains.json', 'agents' => 'agents.json',
        'patches' => 'patches.json', 'music' => 'music_kits.json', 'graffiti' => 'graffiti.json', 'pins' => 'collectibles.json',
    ];

    /** As the plugin's menu groups them (Utilities.GetWeaponCategory); a gun that is not listed is "other". */
    public const array CATEGORIES = [
        'rifles' => ['ak47', 'aug', 'famas', 'galilar', 'm4a1', 'm4a1_silencer', 'sg556'],
        'pistols' => ['cz75a', 'deagle', 'elite', 'fiveseven', 'glock', 'hkp2000', 'p250', 'revolver', 'tec9', 'usp_silencer'],
        'smgs' => ['bizon', 'mac10', 'mp5sd', 'mp7', 'mp9', 'p90', 'ump45'],
        'shotguns' => ['mag7', 'nova', 'sawedoff', 'xm1014'],
        'snipers' => ['awp', 'g3sg1', 'scar20', 'ssg08'],
        'heavy' => ['m249', 'negev'],
        'other' => [],
    ];

    /** The game's rarity colours, as --sp-rarity-1 to 7. */
    private const array RARITIES = ['#b0c3d9' => 1, '#5e98d9' => 2, '#4b69ff' => 3, '#8847ff' => 4, '#d32ce6' => 5, '#eb4b4b' => 6, '#e4ae39' => 7];

    /** @var array<string, array<int, mixed>> */
    private array $read = [];

    public function __construct(private readonly string $folder)
    {
    }

    /**
     * What the plugin takes a definition index for (its Utilities.cs), or null for what has no finishes.
     *
     * @return 'weapons'|'knives'|'gloves'|null
     */
    public static function type(int $def): ?string
    {
        return match (true) {
            $def === 42 || $def === 59 || ($def >= 500 && $def < 600) => 'knives',
            $def > 5000 => 'gloves',
            $def > 0 && $def < 100 => 'weapons',
            default => null,
        };
    }

    /**
     * @param string $type weapons, knives or gloves
     * @return array<int, Item> by definition index, those that have finishes
     */
    public function items(string $type): array
    {
        return array_filter(
            $this->all('weapons'),
            fn (array $item): bool => self::type($item['id']) === $type && $this->finishes($item['id']) !== [],
        );
    }

    /** @return Item|null */
    public function item(int $def): ?array
    {
        $type = self::type($def);

        return $type === null ? null : $this->items($type)[$def] ?? null;
    }

    /** @return array<int, Finish> by paint kit, the rarest first */
    public function finishes(int $def): array
    {
        /** @var array<int, array<int, Finish>> $all */
        $all = $this->load('finishes');

        return $all[$def] ?? [];
    }

    /** @return array<int, Item> by the index the plugin stores */
    public function all(string $kind): array
    {
        /** @var array<int, Item> */
        return $this->load($kind);
    }

    /** @return list<Item> those whose name has every word, newest first */
    public function search(string $kind, string $query, int $limit): array
    {
        $words = preg_split('/\s+/u', mb_strtolower(trim($query)), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $found = [];
        foreach (array_reverse($this->all($kind), true) as $item) {
            $name = mb_strtolower($item['name']);
            foreach ($words as $word) {
                if (!str_contains($name, $word)) {
                    continue 2;
                }
            }
            $found[] = $item;
            if (count($found) === $limit) {
                break;
            }
        }

        return $found;
    }

    /** Weapons and their finishes are enough to open the skin changer. */
    public function isReady(): bool
    {
        return $this->updatedAt('weapons') !== null && $this->updatedAt('finishes') !== null;
    }

    /** @return ?int Unix seconds */
    public function updatedAt(string $kind): ?int
    {
        $file = $this->file($kind);

        return is_file($file) ? (int) filemtime($file) : null;
    }

    /**
     * Downloads one list and replaces the stored one. When anything is wrong with it, the stored one stays.
     *
     * @return int how many items it holds
     * @throws RuntimeException when the source does not answer
     * @throws Refusal when the list cannot be used
     */
    public function import(string $kind, HttpClient $http, string $source): int
    {
        $url = rtrim($source, '/') . '/' . self::KINDS[$kind];
        try {
            $items = self::condense($kind, JsonList::each($http->fetch($url, timeout: 60)));
        } catch (InvalidArgumentException $e) {
            throw new Refusal('weaponskins.catalog.wrong', ['file' => self::KINDS[$kind], 'why' => Phrase::of($e)]);
        }
        if ($items === []) {
            throw new Refusal('weaponskins.catalog.empty', ['file' => self::KINDS[$kind]]);
        }
        is_dir($this->folder) || @mkdir($this->folder, 0755, true);
        $temporary = $this->file($kind) . '.' . bin2hex(random_bytes(4));
        if (@file_put_contents($temporary, json_encode($items, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE)) === false || !@rename($temporary, $this->file($kind))) {
            @unlink($temporary);
            throw new Refusal('weaponskins.catalog.nowrite');
        }
        $this->read[$kind] = $items;

        return $this->count($kind);
    }

    public function count(string $kind): int
    {
        return $kind === 'finishes' ? array_sum(array_map(
            static fn (mixed $f): int => count((array) $f),
            $this->load($kind),
        )) : count($this->load($kind));
    }

    /**
     * @param iterable<array<string, mixed>> $list
     * @return array<int, mixed>
     */
    private static function condense(string $kind, iterable $list): array
    {
        $out = [];
        foreach ($list as $x) {
            $id = is_numeric($x['def_index'] ?? null) ? (int) $x['def_index'] : 0;
            $name = is_string($x['name'] ?? null) ? $x['name'] : '';
            $item = ['id' => $id, 'name' => $name, 'rarity' => self::rarity($x), 'image' => self::image($x['image'] ?? null)];
            // "Sticker | Crown (Foil)" without its first part, which only names the kind.
            $short = ['name' => explode(' | ', $name, 2)[1] ?? $name] + $item;
            if ($kind === 'finishes') {
                self::addFinish($out, $x);
            } elseif ($id <= 0 || $name === '') {
                continue;
            } elseif ($kind === 'weapons') {
                $class = preg_replace('/^base_weapon-/', '', self::text($x['id'] ?? null));
                if (self::type($id) !== null) {
                    $out[$id] = $item + ['class' => (string) $class, 'category' => self::category((string) $class)];
                }
            } elseif ($kind === 'agents') {
                $out[$id] = $item + ['team' => self::text($x['team']['id'] ?? null) === 'counter-terrorists' ? 3 : 2];
            } elseif ($kind === 'pins') {
                self::addPin($out, $item, $x);
            } elseif ($kind === 'graffiti') {
                self::addGraffiti($out, $short, $x);
            } elseif ($kind === 'music' && str_ends_with(self::text($x['id'] ?? null), '_st')) {
                $out[$id] ??= $short; // the same kit once more with StatTrak; a few exist only so
            } else {
                $out[$id] = $short;
            }
        }
        if ($kind === 'finishes') {
            foreach ($out as &$finishes) {
                uasort(
                    $finishes,
                    static fn (array $a, array $b): int => [$b['rarity'], $a['name'], $a['paint']] <=> [$a['rarity'], $b['name'], $b['paint']],
                );
            }
        } else {
            ksort($out);
        }

        return $out;
    }

    /**
     * @param array<int, mixed> $out
     * @param array<string, mixed> $x
     */
    private static function addFinish(array &$out, array $x): void
    {
        $def = $x['weapon']['weapon_id'] ?? null;
        if (!is_int($def) || self::type($def) === null) {
            return;
        }
        $paint = is_numeric($x['paint_index'] ?? null) ? (int) $x['paint_index'] : 0; // none: a knife as it is, "Vanilla"
        $out[$def][$paint] = [
            'paint' => $paint,
            'name' => self::text($x['pattern']['name'] ?? null) ?: 'Vanilla',
            'phase' => self::text($x['phase'] ?? null),
            'rarity' => self::rarity($x),
            'min' => (float) ($x['min_float'] ?? 0),
            'max' => (float) ($x['max_float'] ?? 1),
            'image' => self::image($x['image'] ?? null),
        ];
    }

    /**
     * Pins are among medals and coins. Most exist twice under one name; the plugin keeps the attendance pin, "Genuine" here.
     *
     * @param array<int, mixed> $out
     * @param array{id: int, name: string, rarity: int, image: string} $item
     * @param array<string, mixed> $x
     */
    private static function addPin(array &$out, array $item, array $x): void
    {
        if (($x['type'] ?? null) !== 'Pin') {
            return;
        }
        $isGenuine = ($x['genuine'] ?? false) === true;
        $item['name'] = preg_replace('/^Genuine /', '', $item['name']);
        foreach ($out as $id => $other) {
            if ($other['name'] === $item['name']) {
                if (!$isGenuine) {
                    return;
                }
                unset($out[$id]);
            }
        }
        $out[$item['id']] = $item;
    }

    /**
     * A plain shape is listed once per tint, "X-Axes (Brick Red)" with the id graffiti-1697_1. The plugin stores 1697 and 1.
     *
     * @param array<int, mixed> $out
     * @param array{id: int, name: string, rarity: int, image: string} $item
     * @param array<string, mixed> $x
     */
    private static function addGraffiti(array &$out, array $item, array $x): void
    {
        $tint = is_array($x['tint'] ?? null) ? $x['tint'] : null;
        if ($tint === null) {
            $out[$item['id']] = $item;
        } elseif (preg_match('/_(\d+)$/D', self::text($x['id'] ?? null), $m)) {
            $tintName = self::text($tint['name'] ?? null);
            $hex = self::text($tint['hex_color'] ?? null);
            $out[$item['id']] ??= ['name' => str_replace(" ($tintName)", '', $item['name']), 'tints' => []] + $item;
            $out[$item['id']]['tints'][(int) $m[1]] = [
                'name' => $tintName,
                'hex' => preg_match('/^#[0-9a-f]{6}$/Di', $hex) ? $hex : '#ffffff',
                'image' => $item['image'],
            ];
        }
    }

    private static function category(string $class): string
    {
        foreach (self::CATEGORIES as $category => $weapons) {
            if (in_array(substr($class, 7), $weapons, true)) {
                return $category;
            }
        }

        return 'other';
    }

    /** @param array<string, mixed> $x */
    private static function rarity(array $x): int
    {
        return self::RARITIES[strtolower(self::text($x['rarity']['color'] ?? null))] ?? 1;
    }

    private static function image(mixed $url): string
    {
        return is_string($url) && str_starts_with($url, 'https://') ? $url : '';
    }

    private static function text(mixed $value): string
    {
        return is_string($value) ? $value : '';
    }

    /** @return array<int, mixed> */
    private function load(string $kind): array
    {
        if (!isset($this->read[$kind])) {
            $json = @file_get_contents($this->file($kind));
            $data = $json === false ? null : json_decode($json, true);
            $this->read[$kind] = is_array($data) ? $data : [];
        }

        return $this->read[$kind];
    }

    private function file(string $kind): string
    {
        if (!isset(self::KINDS[$kind])) {
            throw new InvalidArgumentException("The catalog has no $kind.");
        }

        return "$this->folder/$kind.json";
    }
}
