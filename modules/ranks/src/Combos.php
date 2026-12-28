<?php

declare(strict_types=1);

namespace Modules\Ranks;

defined('SP_ROOT') || exit;

/** Names of the combos that Ranks_CustomCombos counts by key. */
final class Combos
{
    private const array SHIPPED = [
        'noscope_hs', 'wallbang_hs', 'knife_hs', 'airborne_sniper',
        'blind_nade', 'nade_double', 'long_noscope',
    ];

    /**
     * @param mixed $own key => name, as the owner wrote them
     * @return string that name, or a translation key
     */
    public static function name(string $key, mixed $own): string
    {
        $name = is_array($own) ? $own[$key] ?? null : null;

        if (is_string($name) && trim($name) !== '') {
            return $name;
        }

        return in_array($key, self::SHIPPED, true) ? "ranks.combo.$key" : ucfirst(str_replace('_', ' ', $key));
    }
}
