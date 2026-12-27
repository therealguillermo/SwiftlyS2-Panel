<?php

declare(strict_types=1);

// The tables of Ranks 1.5.0 after its last migration, with those of its WeaponStats, Elo and CustomCombos add-ons.
$int = static fn (string ...$columns): array => array_fill_keys($columns, 'INTEGER');
$big = static fn (string ...$columns): array => array_fill_keys($columns, 'BIGINT');
$season = ['steam_id' => 'BIGINT', 'name' => 'VARCHAR(128)']
    + $int('points', 'kills', 'deaths', 'assists', 'round_wins', 'round_losses', 'match_wins', 'match_losses', 'bombs_planted', 'bombs_defused', 'headshots', 'hits', 'misses')
    + $big('playtime', 'period') + ['last_seen' => 'TIMESTAMP'];
$elo = ['steam_id' => 'BIGINT', 'period' => 'BIGINT'] + ['rating' => 'DECIMAL(10,4)'] + $int('matches', 'abandons') + ['updated_at' => 'TIMESTAMP'];

return [
    'ranks_players' => $season + ['first_seen' => 'TIMESTAMP'],
    'ranks_players_history' => $season,
    'ranks_weapon_stats' => ['steam_id' => 'BIGINT', 'weapon' => 'VARCHAR(64)'] + $big('shots', 'hits', 'misses', 'damage', 'kills', 'deaths', 'headshots'),
    'ranks_hit_stats' => ['steam_id' => 'BIGINT', 'hitgroup' => 'SMALLINT'] + $big('hits', 'damage'),
    'ranks_combos' => ['steam_id' => 'BIGINT', 'combo_key' => 'VARCHAR(64)', 'count' => 'INTEGER', 'last_at' => 'TIMESTAMP'],
    'ranks_elopoints' => $elo,
    'ranks_elopoints_history' => $elo,
];
