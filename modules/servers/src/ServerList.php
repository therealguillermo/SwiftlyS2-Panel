<?php

declare(strict_types=1);

namespace Modules\Servers;

use App\Core\Module\ModuleSettings;
use App\Core\Query\A2S;
use App\Core\Support\{Cache, Time};

defined('SP_ROOT') || exit;

/**
 * Which servers are up comes from Admins' heartbeat or, for one that sleeps while it is empty, from its answer to A2S.
 * Map and counts come from A2S, and who is on from Admins' open sessions (POC §13).
 */
final class ServerList
{
    /** Admins' own test for "online": 2.5 times its 60 second heartbeat. */
    private const int HEARTBEAT_MS = 150_000;

    public const int REFRESH_SECONDS = 30;

    /** @var list<Server>|null the landing page asks for its list and its figures */
    private ?array $servers = null;

    public function __construct(
        private readonly ModuleSettings $settings,
        private readonly A2S $a2s,
        private readonly Cache $cache,
        private readonly ?ServerMeta $meta = null,
    )
    {
    }

    /** @return list<Server> those that are up first, in the owner's order, then the fullest at the top */
    public function all(): array
    {
        return array_values(array_filter($this->everyone(), fn (Server $s): bool => $this->about($s->guid)['hidden'] === false));
    }

    /** @return list<Server> with those the owner hides */
    public function everyone(): array
    {
        return $this->servers ??= $this->read();
    }

    /** @return array{int, int} who is playing, and the slots of the servers that said how many they have */
    public function playing(): array
    {
        $up = array_filter($this->all(), static fn (Server $s): bool => $s->online);

        return [
            array_sum(array_map(static fn (Server $s): int => $s->count(), $up)),
            array_sum(array_map(static fn (Server $s): int => $s->live['max'] ?? 0, $up)),
        ];
    }

    /**
     * Whether queries get out of this host and back. Only running servers with an address count.
     *
     * @return array{int, int} how many answered lately, and how many should have
     */
    public function answering(): array
    {
        $up = array_filter($this->everyone(), static fn (Server $s): bool => $s->online && $s->ip !== '');

        return [count(array_filter($up, static fn (Server $s): bool => $s->source() === 'a2s')), count($up)];
    }

    /** @return list<Server> */
    private function read(): array
    {
        $db = $this->settings->connection('admins');
        $now = Time::nowMs();
        $rows = $db->all(sprintf(
            'SELECT %s FROM %s',
            implode(', ', array_map($db->quote(...), ['GUID', 'IP', 'Port', 'Hostname', 'LastSeenAt'])),
            $db->quote('servers'),
        ));
        $days = $this->settings->int('hideAfterDays');
        if ($days > 0) {
            $rows = array_values(array_filter($rows, static fn (array $r): bool => (int) $r['LastSeenAt'] > $now - $days * 86_400_000));
        }
        $isUp = static fn (array $r): bool => (int) $r['LastSeenAt'] > $now - self::HEARTBEAT_MS;
        $asked = array_map($this->queried(...), $rows);
        $newest = []; // address => the latest report from it
        foreach ($asked as $i => $address) {
            $newest[$address] = max($newest[$address] ?? 0, (int) $rows[$i]['LastSeenAt']);
        }
        $reachable = [];
        foreach ($asked as $i => $address) {
            if (filter_var(explode(':', $address)[0], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
                $reachable[] = $address;
            }
        }
        $live = $this->live($reachable);
        $pictures = $this->meta?->pictures() ?? [];
        [$sessions, $staff] = [$this->sessions($now), $this->staff()];

        $servers = [];
        foreach ($rows as $i => $r) {
            $answer = $live[$asked[$i]] ?? null;
            // CS2 sleeps while nobody is on, and the heartbeat stops with it, but it still answers. The name and the latest
            // report keep a server that is gone from passing for the one at its address now.
            $isAsleep = !$isUp($r) && $answer !== null && time() - $answer['at'] <= 2 * self::REFRESH_SECONDS
                && $answer['info']['name'] === (string) $r['Hostname'] && (int) $r['LastSeenAt'] === $newest[$asked[$i]];
            $online = $isUp($r) || $isAsleep;
            $answer = $online ? $answer : null;
            $about = $this->about((string) $r['GUID']);
            $on = $online ? $sessions[(string) $r['GUID']] ?? [] : [];
            $servers[] = new Server(
                (string) $r['GUID'],
                (string) $r['IP'],
                (int) $r['Port'],
                $about['name'] === '' ? (string) $r['Hostname'] : $about['name'],
                (int) $r['LastSeenAt'],
                $online,
                $answer['info'] ?? null,
                $answer['at'] ?? 0,
                array_values(array_diff_key($on, $staff)),
                count($on),
                (string) $r['Hostname'],
                $about['mode'],
                $pictures[strtolower(basename($answer['info']['map'] ?? ''))] ?? '',
            );
        }
        $place = fn (Server $s): int => $this->about($s->guid)['order'] ?: PHP_INT_MAX;
        usort($servers, static fn (Server $a, Server $b): int => $b->online <=> $a->online
            ?: $place($a) <=> $place($b)
            ?: $b->count() <=> $a->count()
            ?: $a->hostname <=> $b->hostname);

        return $servers;
    }

    public function find(string $guid): ?Server
    {
        foreach ($this->all() as $server) {
            if ($server->guid === $guid) {
                return $server;
            }
        }

        return null;
    }

    /** @return array{name: string, mode: string, order: int, hidden: bool, query: string} */
    private function about(string $guid): array
    {
        return $this->meta?->of($guid) ?? ServerMeta::NONE;
    }

    /** @param array<string, mixed> $row */
    private function queried(array $row): string
    {
        $host = $this->about((string) $row['GUID'])['query'] ?: (string) $row['IP'];

        return str_contains($host, ':') ? $host : "$host:{$row['Port']}";
    }

    /**
     * Asked at most every 30 seconds, whoever is looking. A server that does not answer keeps its last answer, with
     * the time it is from.
     *
     * @param list<string> $addresses
     * @return array<string, array{at: int, info: array{name: string, map: string, players: int, max: int, bots: int}}>
     */
    private function live(array $addresses): array
    {
        if ($addresses === [] || $this->settings->get('a2s') !== true) {
            return [];
        }

        return $this->cache->remember('servers.a2s', self::REFRESH_SECONDS, function () use ($addresses): array {
            $last = $this->cache->last('servers.a2s');
            $known = array_intersect_key(is_array($last) ? $last : [], array_flip($addresses));
            foreach ($this->a2s->info($addresses) as $address => $info) {
                $known[$address] = ['at' => time(), 'info' => $info];
            }

            return $known;
        });
    }

    /** @return array<string, array<array-key, array{steamId: string, name: string, ip: string, since: int}>> GUID => SteamID => session */
    private function sessions(int $now): array
    {
        $db = $this->settings->connection('admins');
        $q = $db->quote(...);
        $rows = $db->all(
            "SELECT {$q('SteamId64')}, {$q('PlayerName')}, {$q('PlayerIp')}, {$q('Server')}, {$q('ConnectedAt')} FROM {$q('player_sessions')}
              WHERE {$q('DisconnectedAt')} = 0 AND {$q('LastSeenAt')} > :alive ORDER BY {$q('ConnectedAt')}",
            ['alive' => $now - self::HEARTBEAT_MS],
        );
        $out = [];
        foreach ($rows as $r) {
            $out[(string) $r['Server']][(string) $r['SteamId64']] = [
                'steamId' => (string) $r['SteamId64'],
                'name' => (string) $r['PlayerName'],
                'ip' => (string) $r['PlayerIp'],
                'since' => (int) $r['ConnectedAt'],
            ];
        }

        return $out;
    }

    /** @return array<array-key, int> the SteamIDs to leave out, as keys */
    private function staff(): array
    {
        if ($this->settings->get('hideStaff') !== true) {
            return [];
        }
        $db = $this->settings->connection('admins');

        return array_flip(array_map(
            strval(...),
            array_column($db->all("SELECT {$db->quote('SteamId64')} FROM {$db->quote('admins')}"), 'SteamId64'),
        ));
    }
}
