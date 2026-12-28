<?php

declare(strict_types=1);

namespace Modules\Admins;

use App\Core\Db\Connection;
use App\Core\Module\ModuleSettings;
use App\Core\Support\Time;

defined('SP_ROOT') || exit;

/** player_sessions: who was on which server and when, and the names players go by. */
final readonly class Sessions
{
    /** A session that has not been seen for this long ended without being closed: the plugin's own test. */
    public const int ALIVE_MS = 150_000;

    /** After this long, what the plugins save when a player leaves is in the database. */
    public const int SAVING_MS = 30_000;

    private const int SHOWN = 100;

    public function __construct(private ModuleSettings $settings)
    {
    }

    /** @return list<array{name: string, ip: string, server: string, connected: int, ended: int, online: bool}> the latest hundred */
    public function ofPlayer(string $steamId): array
    {
        $q = $this->db()->quote(...);
        $alive = Time::nowMs() - self::ALIVE_MS;

        return array_map(static function (array $r) use ($alive): array {
            $online = (int) $r['DisconnectedAt'] === 0 && (int) $r['LastSeenAt'] > $alive;

            return [
                'name' => (string) $r['PlayerName'],
                'ip' => (string) $r['PlayerIp'],
                'server' => (string) $r['Server'],
                'connected' => (int) $r['ConnectedAt'],
                'ended' => (int) $r['DisconnectedAt'] ?: (int) $r['LastSeenAt'],
                'online' => $online,
            ];
        }, $this->db()->all("SELECT * FROM {$q('player_sessions')} WHERE {$q('SteamId64')} = :id ORDER BY {$q('ConnectedAt')} DESC LIMIT " . self::SHOWN, ['id' => (int) $steamId]));
    }

    /** On a server, or, with $graceMs, no longer than that ago. */
    public function isOnline(string $steamId, int $graceMs = 0): bool
    {
        $q = $this->db()->quote(...);
        $now = Time::nowMs();

        return $this->db()->one(
            "SELECT 1 AS n FROM {$q('player_sessions')} WHERE {$q('SteamId64')} = :id
                AND (({$q('DisconnectedAt')} = 0 AND {$q('LastSeenAt')} > :alive) OR {$q('DisconnectedAt')} > :left)",
            ['id' => (int) $steamId, 'alive' => $now - self::ALIVE_MS, 'left' => $graceMs === 0 ? PHP_INT_MAX : $now - $graceMs],
        ) !== null;
    }

    /** Where a player is connected from right now, or ''. */
    public function address(string $steamId): string
    {
        return (string) $this->db()->value(
            "SELECT {$this->db()->quote('PlayerIp')} FROM {$this->open()} AND {$this->db()->quote('SteamId64')} = :id ORDER BY {$this->db()->quote('Id')} DESC",
            ['id' => (int) $steamId, 'alive' => Time::nowMs() - self::ALIVE_MS],
        );
    }

    /** @return array<array-key, string> SteamID => name of everyone connected from an address right now */
    public function onAddress(string $ip): array
    {
        $q = $this->db()->quote(...);

        return array_map(strval(...), array_column($this->db()->all(
            "SELECT {$q('SteamId64')} AS id, {$q('PlayerName')} AS name FROM {$this->open()} AND {$q('PlayerIp')} = :ip",
            ['ip' => $ip, 'alive' => Time::nowMs() - self::ALIVE_MS],
        ), 'name', 'id'));
    }

    /**
     * @param list<string> $steamIds
     * @return array<array-key, string> SteamID => the name of the latest session
     */
    public function names(array $steamIds): array
    {
        if ($steamIds === []) {
            return [];
        }
        $q = $this->db()->quote(...);
        $params = [];
        foreach (array_values($steamIds) as $i => $id) {
            $params["id$i"] = (int) $id;
        }
        $in = implode(', ', array_map(static fn (string $p): string => ":$p", array_keys($params)));

        return array_column($this->db()->all(
            "SELECT {$q('SteamId64')} AS id, {$q('PlayerName')} AS name FROM {$q('player_sessions')}
              WHERE {$q('Id')} IN (SELECT MAX({$q('Id')}) FROM {$q('player_sessions')} WHERE {$q('SteamId64')} IN ($in) GROUP BY {$q('SteamId64')})",
            $params,
        ), 'name', 'id');
    }

    /** @return list<array{string, string}> the latest name of everyone who ever used a matching one */
    public function search(string $query): array
    {
        $q = $this->db()->quote(...);
        $ids = array_map(strval(...), array_column($this->db()->all(
            "SELECT {$q('SteamId64')} AS id, MAX({$q('LastSeenAt')}) AS seen FROM {$q('player_sessions')}
              WHERE LOWER({$q('PlayerName')}) LIKE :name ESCAPE '!' GROUP BY {$q('SteamId64')} ORDER BY seen DESC LIMIT 50",
            ['name' => self::like($query)],
        ), 'id'));
        $names = $this->names($ids);

        return array_map(static fn (string $id): array => [$id, $names[$id] ?? $id], $ids);
    }

    /** Matches the text anywhere, with its own % and _ meaning themselves. */
    public static function like(string $text): string
    {
        return '%' . strtr(mb_strtolower($text), ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
    }

    /** The sessions of players who are on a server now. */
    private function open(): string
    {
        $q = $this->db()->quote(...);

        return "{$q('player_sessions')} WHERE {$q('DisconnectedAt')} = 0 AND {$q('LastSeenAt')} > :alive";
    }

    private function db(): Connection
    {
        return $this->settings->connection('admins');
    }
}
