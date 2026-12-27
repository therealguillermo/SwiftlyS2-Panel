<?php

declare(strict_types=1);

// The tables of WeaponSkins 0.11.1 after its last migration.
$none = "VARCHAR(128) DEFAULT '0;0;0;0;0;0;0'";
$row = static fn (int $length, array $columns, string ...$key): array => ['steamid' => "VARCHAR($length)", 'weapon_team' => 'INTEGER'] + $columns + ['unique' => ['steamid', 'weapon_team', ...$key]];

return [
    'wp_player_skins' => $row(18, [
        'weapon_defindex' => 'INTEGER', 'weapon_paint_id' => 'INTEGER', 'weapon_wear' => 'REAL DEFAULT 0.000001', 'weapon_seed' => 'INTEGER DEFAULT 0',
        'weapon_nametag' => 'VARCHAR(128) NULL', 'weapon_stattrak' => 'SMALLINT DEFAULT 0', 'weapon_stattrak_count' => 'INTEGER DEFAULT 0',
        'weapon_sticker_0' => $none, 'weapon_sticker_1' => $none, 'weapon_sticker_2' => $none, 'weapon_sticker_3' => $none, 'weapon_sticker_4' => $none, 'weapon_sticker_5' => $none,
        'weapon_keychain' => "VARCHAR(128) DEFAULT '0;0;0;0;0'",
    ], 'weapon_defindex'),
    'wp_player_knife' => $row(18, ['knife' => 'VARCHAR(64)']),
    'wp_player_gloves' => $row(18, ['weapon_defindex' => 'INTEGER']),
    'wp_player_agents' => $row(18, ['agent_index' => 'INTEGER']),
    'wp_player_agent_patches' => $row(64, ['slot' => 'INTEGER', 'patch_id' => 'INTEGER'], 'slot'),
    'wp_player_music' => $row(64, ['music_id' => 'INTEGER']),
    'wp_player_pins' => $row(64, ['id' => 'INTEGER']),
    'wp_player_graffiti' => ['steamid' => 'VARCHAR(64)', 'graffiti_id' => 'INTEGER', 'tint_id' => 'INTEGER', 'unique' => ['steamid']],
];
