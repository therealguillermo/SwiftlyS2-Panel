<?php

declare(strict_types=1);

namespace Modules\WeaponSkins;

defined('SP_ROOT') || exit;

/** A row of wp_player_skins: what one weapon, knife or pair of gloves looks like for one team. */
final readonly class Skin
{
    public const int STICKERS = 6;
    private const string NO_STICKER = '0;0;0;0;0;0;0';
    private const string NO_CHARM = '0;0;0;0;0';

    /** @param list<string> $stickers six of "id;schema;x;y;wear;scale;rotation" */
    public function __construct(
        public int $def,
        public int $paint = 0,
        public float $wear = 0.000001,
        public int $seed = 0,
        public string $nametag = '',
        public bool $isStatTrak = false,
        public int $kills = 0,
        public array $stickers = [self::NO_STICKER, self::NO_STICKER, self::NO_STICKER, self::NO_STICKER, self::NO_STICKER, self::NO_STICKER],
        public string $charm = self::NO_CHARM,
    ) {
    }

    /** @param array<string, mixed> $r */
    public static function fromRow(array $r): self
    {
        return new self(
            (int) $r['weapon_defindex'],
            (int) $r['weapon_paint_id'],
            (float) $r['weapon_wear'],
            (int) $r['weapon_seed'],
            (string) $r['weapon_nametag'],
            (bool) $r['weapon_stattrak'],
            (int) $r['weapon_stattrak_count'],
            array_map(static fn (int $i): string => self::fields((string) $r["weapon_sticker_$i"], self::NO_STICKER), range(0, self::STICKERS - 1)),
            self::fields((string) $r['weapon_keychain'], self::NO_CHARM),
        );
    }

    /** One with another number of fields stops the plugin from loading any skin of the player, so it is not kept. */
    private static function fields(string $value, string $none): string
    {
        return substr_count($value, ';') === substr_count($none, ';') ? $value : $none;
    }

    /** As the plugin's menu places it: schema 1337 is the weapon's own spot. The same sticker again stays where it was moved to. */
    public static function sticker(int $id, string $current): string
    {
        return $id === (int) $current ? $current : ($id === 0 ? self::NO_STICKER : "$id;1337;0;0;0;1;0");
    }

    public static function charm(int $id, string $current): string
    {
        return $id === (int) $current ? $current : ($id === 0 ? self::NO_CHARM : "$id;0;0;0;0");
    }

    /** @return list<int> 0 for an empty slot */
    public function stickerIds(): array
    {
        return array_map(intval(...), $this->stickers);
    }

    public function charmId(): int
    {
        return (int) $this->charm;
    }

    /** @return array<string, scalar|null> every column but the key's steamid and weapon_team */
    public function row(): array
    {
        $row = [
            'weapon_defindex' => $this->def,
            'weapon_paint_id' => $this->paint,
            'weapon_wear' => $this->wear,
            'weapon_seed' => $this->seed,
            'weapon_nametag' => $this->nametag === '' ? null : $this->nametag,
            'weapon_stattrak' => (int) $this->isStatTrak,
            'weapon_stattrak_count' => $this->kills,
            'weapon_keychain' => $this->charm,
        ];
        foreach ($this->stickers as $i => $sticker) {
            $row["weapon_sticker_$i"] = $sticker;
        }

        return $row;
    }

    /** @return 'fn'|'mw'|'ft'|'ww'|'bs' */
    public function exterior(): string
    {
        return match (true) {
            $this->wear < 0.07 => 'fn',
            $this->wear < 0.15 => 'mw',
            $this->wear < 0.38 => 'ft',
            $this->wear < 0.45 => 'ww',
            default => 'bs',
        };
    }
}
