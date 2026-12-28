<?php

declare(strict_types=1);

namespace Modules\Ranks;

defined('SP_ROOT') || exit;

/** Names for what Ranks_WeaponStats stores: weapon_<name>, or what else can deal damage. */
final class Weapons
{
    private const array NAMES = [
        'ak47' => 'AK-47', 'aug' => 'AUG', 'awp' => 'AWP', 'bizon' => 'PP-Bizon', 'cz75a' => 'CZ75-Auto', 'deagle' => 'Desert Eagle', 'elite' => 'Dual Berettas',
        'famas' => 'FAMAS', 'fiveseven' => 'Five-SeveN', 'g3sg1' => 'G3SG1', 'galilar' => 'Galil AR', 'glock' => 'Glock-18', 'hegrenade' => 'ranks.weapon.hegrenade',
        'flashbang' => 'ranks.weapon.flashbang', 'knife' => 'ranks.weapon.knife', 'molotov' => 'ranks.weapon.molotov', 'decoy' => 'ranks.weapon.decoy', 'hkp2000' => 'P2000', 'incgrenade' => 'ranks.weapon.incgrenade', 'inferno' => 'ranks.weapon.inferno', 'm249' => 'M249', 'm4a1' => 'M4A4', 'm4a1_silencer' => 'M4A1-S',
        'mac10' => 'MAC-10', 'mag7' => 'MAG-7', 'mp5sd' => 'MP5-SD', 'mp7' => 'MP7', 'mp9' => 'MP9', 'p250' => 'P250', 'p90' => 'P90', 'planted_c4' => 'C4',
        'revolver' => 'R8 Revolver', 'sawedoff' => 'Sawed-Off', 'scar20' => 'SCAR-20', 'sg556' => 'SG 553', 'smokegrenade' => 'ranks.weapon.smokegrenade', 'ssg08' => 'SSG 08',
        'taser' => 'Zeus x27', 'tec9' => 'Tec-9', 'ump45' => 'UMP-45', 'usp_silencer' => 'USP-S', 'xm1014' => 'XM1014',
    ];

    /** @return string its name, or a translation key where that is a word and not a name */
    public static function name(string $stored): string
    {
        $weapon = str_starts_with($stored, 'weapon_') ? substr($stored, 7) : $stored;

        return self::NAMES[$weapon] ?? ucwords(strtr($weapon, '_', ' '));
    }
}
