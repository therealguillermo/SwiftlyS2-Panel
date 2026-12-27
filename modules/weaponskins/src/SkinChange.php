<?php

declare(strict_types=1);

namespace Modules\WeaponSkins;

use Closure;
use InvalidArgumentException;

defined('SP_ROOT') || exit;

/**
 * What a player asked for on the finish page. It is applied to the row as it is now, by the plugin's
 * ApplyWeaponUpdateRules: what the player may not change keeps its value, whatever the form sent.
 */
final readonly class SkinChange
{
    private const int MAX_SEED = 999;
    private const int MAX_NAMETAG = 32;

    private float $wear;
    private int $seed;
    private string $nametag;

    /** Null when the count was left alone. The game may have counted kills since the page was opened. */
    public ?int $kills;

    /**
     * @param array<array-key, int> $stickers by slot; a slot that is missing stays as it is, as does a charm that is null
     * @throws InvalidArgumentException with the translation key of what is wrong
     */
    public function __construct(
        private int $paint,
        string $wear,
        string $seed,
        string $nametag,
        private bool $isStatTrak,
        string $kills,
        string $killsShown,
        private array $stickers,
        private ?int $charm,
    ) {
        $wear = strtr(trim($wear), ',', '.');
        $this->wear = is_numeric($wear) ? (float) $wear : -1;
        if ($this->wear < 0 || $this->wear > 1) {
            throw new InvalidArgumentException('weaponskins.error.wear');
        }
        $this->seed = self::whole($seed, self::MAX_SEED, 'weaponskins.error.seed');
        $clean = preg_replace('/\p{C}+/u', '', $nametag); // null when it is not UTF-8
        $this->nametag = trim($clean ?? '');
        if ($clean === null || mb_strlen($this->nametag) > self::MAX_NAMETAG) {
            throw new InvalidArgumentException('weaponskins.error.nametag');
        }
        // The plugin's column is utf8mb3 in MySQL and MariaDB, which refuse emoji.
        if (preg_match('/[\x{10000}-\x{10FFFF}]/u', $this->nametag) === 1) {
            throw new InvalidArgumentException('weaponskins.error.emoji');
        }
        $this->kills = $kills === $killsShown ? null : self::whole($kills, 2_147_483_647, 'weaponskins.error.kills');
    }

    private static function whole(string $value, int $max, string $error): int
    {
        $number = filter_var(trim($value), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => $max]]);

        return $number === false ? throw new InvalidArgumentException($error) : $number;
    }

    /**
     * @param Closure(string): bool $may by a key of ItemPermissions
     * @throws InvalidArgumentException
     */
    public function on(Skin $now, Closure $may, Catalog $catalog): Skin
    {
        $type = Catalog::type($now->def);
        if ($this->paint !== $now->paint && !isset($catalog->finishes($now->def)[$this->paint])) {
            throw new InvalidArgumentException('weaponskins.error.finish');
        }
        $hasStatTrak = $type !== 'gloves' && $may('StatTrak');
        $stickers = $now->stickers;
        $charm = $now->charm;
        if ($type === 'weapons' && $may('Stickers')) {
            foreach ($stickers as $i => $current) {
                $stickers[$i] = Skin::sticker($this->known('stickers', $this->stickers[$i] ?? (int) $current, (int) $current, $catalog), $current);
            }
        }
        if ($type === 'weapons' && $may('Keychains')) {
            $charm = Skin::charm($this->known('charms', $this->charm ?? $now->charmId(), $now->charmId(), $catalog), $charm);
        }

        return new Skin(
            $now->def,
            $this->paint,
            $may('Wear') ? $this->wear : $now->wear,
            $may('Seed') ? $this->seed : $now->seed,
            $type !== 'gloves' && $may('Nametag') ? $this->nametag : $now->nametag,
            $hasStatTrak ? $this->isStatTrak : $now->isStatTrak,
            $hasStatTrak ? $this->kills ?? $now->kills : $now->kills,
            array_values($stickers),
            $charm,
        );
    }

    /** What is on the weapon already may stay, even when the catalog does not know it. */
    private function known(string $kind, int $id, int $current, Catalog $catalog): int
    {
        return $id === 0 || $id === $current || isset($catalog->all($kind)[$id]) ? $id : throw new InvalidArgumentException("weaponskins.error.$kind");
    }
}
