<?php

declare(strict_types=1);

namespace Modules\WeaponSkins;

use App\Core\Db\Connection;
use App\Core\Module\ModuleSettings;

defined('SP_ROOT') || exit;

/**
 * What players chose, in the plugin's wp_player_* tables and written the way its DatabaseService writes them. steamid is
 * text there: compared with a number, MySQL would leave the index and read the whole table.
 */
final readonly class Loadout
{
    public const int T = 2;
    public const int CT = 3;
    public const int PATCHES = 5;

    public function __construct(private ModuleSettings $settings)
    {
    }

    /** @return array<int, Skin> by definition index: every row of the team, also of knives and gloves that are not worn now */
    public function skins(string $steamId, int $team): array
    {
        $skins = [];
        foreach ($this->rows('wp_player_skins', $steamId, $team) as $row) {
            $skin = Skin::fromRow($row);
            $skins[$skin->def] = $skin;
        }

        return $skins;
    }

    /** @return ?string its class name, weapon_knife_karambit */
    public function knife(string $steamId, int $team): ?string
    {
        $row = $this->rows('wp_player_knife', $steamId, $team)[0] ?? null;

        return $row === null ? null : (string) $row['knife'];
    }

    /** @return ?int their definition index */
    public function gloves(string $steamId, int $team): ?int
    {
        return $this->index('wp_player_gloves', 'weapon_defindex', $steamId, $team);
    }

    public function agent(string $steamId, int $team): ?int
    {
        return $this->index('wp_player_agents', 'agent_index', $steamId, $team);
    }

    /** @return array<int, int> slot => patch, without the empty ones */
    public function patches(string $steamId, int $team): array
    {
        return array_map(intval(...), array_column($this->rows('wp_player_agent_patches', $steamId, $team), 'patch_id', 'slot'));
    }

    public function music(string $steamId): ?int
    {
        return $this->index('wp_player_music', 'music_id', $steamId);
    }

    public function pin(string $steamId): ?int
    {
        return $this->index('wp_player_pins', 'id', $steamId);
    }

    /** @return array{int, int}|null graffiti and tint */
    public function graffiti(string $steamId): ?array
    {
        $row = $this->rows('wp_player_graffiti', $steamId)[0] ?? null;

        return $row === null ? null : [(int) $row['graffiti_id'], (int) $row['tint_id']];
    }

    /**
     * Saves the skins and wears them. A knife needs its row in wp_player_skins even without a finish: the plugin drops a
     * knife that has none while the team has other skins.
     *
     * @param array<int, Skin> $skins by team, all of one item
     * @param string $class of the item
     * @param bool $withKills false leaves the StatTrak count to the game, which may have counted since it was read
     */
    public function wear(string $steamId, array $skins, string $class, bool $withKills): void
    {
        $this->db()->transaction(static function (Connection $db) use ($steamId, $skins, $class, $withKills): void {
            foreach ($skins as $team => $skin) {
                $key = ['steamid' => $steamId, 'weapon_team' => $team];
                $row = $key + $skin->row();
                if (!$withKills) {
                    unset($row['weapon_stattrak_count']);
                }
                $db->upsert('wp_player_skins', $row, ['steamid', 'weapon_team', 'weapon_defindex']);
                match (Catalog::type($skin->def)) {
                    'knives' => $db->upsert('wp_player_knife', $key + ['knife' => $class], array_keys($key)),
                    'gloves' => $db->upsert('wp_player_gloves', $key + ['weapon_defindex' => $skin->def], array_keys($key)),
                    default => null,
                };
            }
        });
    }

    /**
     * Back to what the player has without the plugin. As in the plugin's menu, a knife or gloves keep their finish for the
     * next time they are chosen.
     *
     * @param list<int> $teams
     */
    public function takeOff(string $steamId, array $teams, int $def, string $class): void
    {
        [$table, $column, $value] = match (Catalog::type($def)) {
            'knives' => ['wp_player_knife', 'knife', $class],
            'gloves' => ['wp_player_gloves', 'weapon_defindex', $def],
            default => ['wp_player_skins', 'weapon_defindex', $def],
        };
        $this->db()->transaction(function (Connection $db) use ($steamId, $teams, $table, $column, $value): void {
            foreach ($teams as $team) {
                $db->execute(
                    "DELETE FROM {$db->quote($table)} WHERE steamid = :id AND weapon_team = :team AND {$db->quote($column)} = :value",
                    ['id' => $steamId, 'team' => $team, 'value' => $value],
                );
            }
        });
    }

    public function setAgent(string $steamId, int $team, ?int $agent): void
    {
        $this->setIndex('wp_player_agents', 'agent_index', $steamId, [$team], $agent, [$team]);
    }

    /** @param array<int, int> $patches slot => patch; a slot that is missing or 0 is emptied */
    public function setPatches(string $steamId, int $team, array $patches): void
    {
        $this->db()->transaction(static function (Connection $db) use ($steamId, $team, $patches): void {
            for ($slot = 0; $slot < self::PATCHES; $slot++) {
                $key = ['steamid' => $steamId, 'weapon_team' => $team, 'slot' => $slot];
                if (($patches[$slot] ?? 0) === 0) {
                    $db->execute(
                        "DELETE FROM {$db->quote('wp_player_agent_patches')} WHERE steamid = :steamid AND weapon_team = :weapon_team AND slot = :slot",
                        $key,
                    );
                } else {
                    $db->upsert('wp_player_agent_patches', $key + ['patch_id' => $patches[$slot]], array_keys($key));
                }
            }
        });
    }

    /** The plugin writes music kits for teams 0 and 1. */
    public function setMusic(string $steamId, ?int $kit): void
    {
        $this->setIndex('wp_player_music', 'music_id', $steamId, [0, 1], $kit);
    }

    public function setPin(string $steamId, ?int $pin): void
    {
        $this->setIndex('wp_player_pins', 'id', $steamId, [self::T, self::CT], $pin);
    }

    public function setGraffiti(string $steamId, ?int $graffiti, int $tint = 0): void
    {
        $db = $this->db();
        if ($graffiti === null) {
            $db->execute("DELETE FROM {$db->quote('wp_player_graffiti')} WHERE steamid = :id", ['id' => $steamId]);
        } else {
            $db->upsert('wp_player_graffiti', ['steamid' => $steamId, 'graffiti_id' => $graffiti, 'tint_id' => $tint], ['steamid']);
        }
    }

    /**
     * One choice per player and team. Without $only it counts for both teams, and rows that WeaponPaints left under other
     * team numbers go: the plugin takes any one of a player's rows, so an old choice could win.
     *
     * @param list<int> $teams
     * @param list<int>|null $only
     */
    private function setIndex(string $table, string $column, string $steamId, array $teams, ?int $value, ?array $only = null): void
    {
        $this->db()->transaction(function (Connection $db) use ($table, $column, $steamId, $teams, $value, $only): void {
            foreach ($value === null ? [] : $teams as $team) {
                $db->upsert($table, ['steamid' => $steamId, 'weapon_team' => $team, $column => $value], ['steamid', 'weapon_team']);
            }
            foreach ($this->rows($table, $steamId) as $row) {
                $team = (int) $row['weapon_team'];
                if ($only === null ? $value === null || !in_array($team, $teams, true) : $value === null && in_array($team, $only, true)) {
                    $db->execute("DELETE FROM {$db->quote($table)} WHERE steamid = :id AND weapon_team = :team", ['id' => $steamId, 'team' => $team]);
                }
            }
        });
    }

    private function index(string $table, string $column, string $steamId, ?int $team = null): ?int
    {
        $row = $this->rows($table, $steamId, $team)[0] ?? null;

        return $row === null ? null : (int) $row[$column];
    }

    /** @return list<array<string, mixed>> */
    private function rows(string $table, string $steamId, ?int $team = null): array
    {
        $db = $this->db();

        return $db->all(
            "SELECT * FROM {$db->quote($table)} WHERE steamid = :id" . ($team === null ? '' : ' AND weapon_team = :team'),
            ['id' => $steamId] + ($team === null ? [] : ['team' => $team]),
        );
    }

    private function db(): Connection
    {
        return $this->settings->connection('weaponskins');
    }
}
