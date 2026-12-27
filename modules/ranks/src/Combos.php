<?php

declare(strict_types=1);

namespace Modules\Ranks;

defined('SP_ROOT') || exit;

/** Names of the combos that Ranks_CustomCombos counts by key. */
final class Combos
{
    private const array SHIPPED = [
        'noscope_hs' => 'No-scope headshot', 'wallbang_hs' => 'Wallbang headshot', 'knife_hs' => 'Knife headshot', 'airborne_sniper' => 'Airborne sniper kill',
        'blind_nade' => 'Blind grenade kill', 'nade_double' => 'Grenade double kill', 'long_noscope' => 'Long-range no-scope',
    ];

    /** @param mixed $own key => name, as the owner wrote them */
    public static function name(string $key, mixed $own): string
    {
        $name = is_array($own) ? $own[$key] ?? null : null;

        return is_string($name) && trim($name) !== '' ? $name : self::SHIPPED[$key] ?? ucfirst(str_replace('_', ' ', $key));
    }
}
