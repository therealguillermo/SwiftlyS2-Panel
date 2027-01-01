<?php

declare(strict_types=1);

namespace Modules\Admins;

use App\Core\Db\Connection;
use App\Core\Module\ModuleSettings;
use App\Core\Support\{SteamId, Time};

defined('SP_ROOT') || exit;

/** The plugin's bans, and its sanctions with each silence put back together. */
final class Punishments
{
    public const int PER_PAGE = 25;
    public const array STATUSES = ['active', 'expired', 'lifted'];
    public const array KINDS = ['gag', 'mute', 'silence'];

    /** Punishment::status() in SQL. */
    private const string STATE = "CASE WHEN t.expires_at = 0 OR t.expires_at > :now THEN 'active' WHEN t.lifted = 1 THEN 'lifted' ELSE 'expired' END";

    /** @var array<string, string>|null */
    private ?array $servers = null;

    public function __construct(private readonly ModuleSettings $settings)
    {
    }

    /**
     * @param array{status: string, kind: string, scope: string, q: string} $filter
     * @return array{rows: list<Punishment>, counts: array<string, int>, total: int} counts by status and 'all', total with the status applied
     */
    public function page(string $list, array $filter, int $page): array
    {
        [$where, $params] = $this->where($list, $filter);
        $now = Time::nowMs();
        $state = self::STATE;
        $counts = array_fill_keys(self::STATUSES, 0);
        foreach ($this->db()->all("SELECT $state AS state, COUNT(*) AS n FROM ({$this->records($list)}) t WHERE $where GROUP BY state", $params + ['now' => $now]) as $row) {
            $counts[(string) $row['state']] = (int) $row['n'];
        }
        $counts['all'] = array_sum($counts);
        $status = in_array($filter['status'], self::STATUSES, true) ? $filter['status'] : 'all';
        $only = $status === 'all' ? '' : " AND $state = '$status'";

        return [
            'rows' => $this->read(
                $list,
                "WHERE $where$only ORDER BY t.created_at DESC, t.id DESC LIMIT " . self::PER_PAGE . ' OFFSET ' . max(0, $page - 1) * self::PER_PAGE,
                $params + ($only === '' ? [] : ['now' => $now]),
            ),
            'counts' => $counts,
            'total' => $counts[$status],
        ];
    }

    /** By either of a silence's two ids. */
    public function find(string $list, int $id): ?Punishment
    {
        return $this->read($list, 'WHERE t.id = :id OR t.last_id = :other', ['id' => $id, 'other' => $id])[0] ?? null;
    }

    /**
     * The punishment that makes another one pointless: on the same SteamID or address, and either given for the same
     * place, however long, or for every server until then or longer.
     *
     * @param ?int $sanction SanctionKind, which a silence holds both of; null for a ban
     * @param int $type BanType or SanctionType, which says what $target is
     * @param ?string $server null for every server
     * @param int $until Unix milliseconds; 0 is for ever
     */
    public function active(string $list, ?int $sanction, int $type, int|string $target, ?string $server, int $until): ?Punishment
    {
        $params = ['type' => $type, 'target' => $target, 'now' => Time::nowMs()];
        $place = 't.is_global = 1';
        if ($server !== null) {
            $place = '(t.is_global = 0 AND t.server = :server OR t.is_global = 1 AND (t.expires_at = 0'
                . ($until === 0 ? '' : ' OR t.expires_at >= :until') . '))';
            $params += ['server' => $server] + ($until === 0 ? [] : ['until' => $until]);
        }
        $kind = '';
        if ($sanction !== null) {
            $kind = ' AND (t.first_kind = :first OR t.last_kind = :last)';
            $params += ['first' => $sanction, 'last' => $sanction];
        }
        $column = is_int($target) ? 't.steam_id' : 't.player_ip';

        return $this->read(
            $list,
            "WHERE t.type = :type AND $column = :target AND (t.expires_at = 0 OR t.expires_at > :now) AND $place$kind ORDER BY t.id LIMIT 1",
            $params,
        )[0] ?? null;
    }

    /** @return list<Punishment> bans and comms together, newest first */
    public function recent(int $limit): array
    {
        $end = "ORDER BY t.created_at DESC, t.id DESC LIMIT $limit";

        return array_slice(self::newestFirst([...$this->read('bans', $end), ...$this->read('comms', $end)]), 0, $limit);
    }

    public function activeBans(): int
    {
        return (int) $this->db()->value(
            "SELECT COUNT(*) FROM ({$this->records('bans')}) t WHERE " . self::STATE . " = 'active'",
            ['now' => Time::nowMs()],
        );
    }

    /** Bans and comms given since then, in Unix milliseconds. */
    public function givenSince(int $time): int
    {
        return array_sum(array_map(
            fn (string $list): int => (int) $this->db()->value(
                "SELECT COUNT(*) FROM ({$this->records($list)}) t WHERE t.created_at > :since",
                ['since' => $time],
            ),
            ['bans', 'comms'],
        ));
    }

    /** @return list<Punishment> */
    public function ofPlayer(string $steamId): array
    {
        return self::newestFirst([...$this->read('bans', '', [], $steamId), ...$this->read('comms', '', [], $steamId)]);
    }

    /** @return list<string> the kinds that hold a player right now */
    public function activeKinds(string $steamId): array
    {
        return array_values(array_unique(array_map(
            static fn (Punishment $p): string => $p->kind,
            array_filter($this->ofPlayer($steamId), static fn (Punishment $p): bool => $p->status() === 'active'),
        )));
    }

    /** @return array<string, string> GUID => hostname */
    public function servers(): array
    {
        if ($this->servers === null) {
            $q = $this->db()->quote(...);
            $rows = $this->db()->all("SELECT {$q('GUID')}, {$q('Hostname')} FROM {$q('servers')} ORDER BY {$q('Hostname')}");
            $this->servers = array_map(strval(...), array_column($rows, 'Hostname', 'GUID'));
        }

        return $this->servers;
    }

    /**
     * @param list<Punishment> $rows
     * @return list<Punishment>
     */
    private static function newestFirst(array $rows): array
    {
        usort($rows, static fn (Punishment $a, Punishment $b): int => $b->createdAt <=> $a->createdAt);

        return $rows;
    }

    /**
     * @param array<string, scalar> $params
     * @return list<Punishment>
     */
    private function read(string $list, string $rest, array $params = [], ?string $steamId = null): array
    {
        $rows = $this->db()->all(
            "SELECT t.* FROM ({$this->records($list, $steamId !== null)}) t $rest",
            $params + ($steamId === null ? [] : ['steam_id' => (int) $steamId]),
        );

        return array_map(static fn (array $row): Punishment => Punishment::fromRow($list, $row), $rows);
    }

    /**
     * One row per punishment. A silence is a gag row and a mute row written together: they are one again by the key of
     * POC §8.1, as long as both still end at the same time. Once one half is lifted alone, each is shown by itself.
     */
    private function records(string $list, bool $ofPlayer = false): string
    {
        $q = $this->db()->quote(...);
        [$table, $type, $global] = $list === 'bans' ? ['bans', 'BanType', 'GlobalBan'] : ['sanctions', 'SanctionType', 'GlobalSanction'];
        $same = [
            'steam_id' => 'SteamId64', 'player_ip' => 'PlayerIp', 'type' => $type, 'expires_at' => 'ExpiresAt', 'length' => 'Length', 'reason' => 'Reason',
            'admin_steam_id' => 'AdminSteamId64', 'server' => 'Server', 'created_at' => 'CreatedAt',
        ];
        $columns = implode(', ', array_map(static fn (string $as, string $c): string => "{$q($c)} AS $as", array_keys($same), $same))
            . ", CASE WHEN {$q($global)} THEN 1 ELSE 0 END AS is_global";
        $lifted = "CASE WHEN {$q('Status')} = 1 THEN 1 ELSE 0 END";
        $where = $ofPlayer ? " WHERE {$q('SteamId64')} = :steam_id" : '';
        if ($list === 'bans') {
            return "SELECT {$q('Id')} AS id, {$q('Id')} AS last_id, 0 AS first_kind, 0 AS last_kind, {$q('PlayerName')} AS player_name, {$q('AdminName')} AS admin_name, $lifted AS lifted, $columns FROM {$q($table)}$where";
        }

        return "SELECT MIN({$q('Id')}) AS id, MAX({$q('Id')}) AS last_id, MIN({$q('SanctionKind')}) AS first_kind, MAX({$q('SanctionKind')}) AS last_kind,
                MAX({$q('PlayerName')}) AS player_name, MAX({$q('AdminName')}) AS admin_name, MAX($lifted) AS lifted, $columns
            FROM {$q($table)}$where GROUP BY " . implode(', ', array_map($q, [...array_values($same), $global]));
    }

    /**
     * @param array{status: string, kind: string, scope: string, q: string} $filter
     * @return array{string, array<string, scalar>}
     */
    private function where(string $list, array $filter): array
    {
        $where = ['1 = 1'];
        $params = [];
        if ($list === 'comms') {
            $where[] = match ($filter['kind']) {
                'gag' => 't.first_kind = 1 AND t.last_kind = 1',
                'mute' => 't.first_kind = 2 AND t.last_kind = 2',
                'silence' => 't.first_kind <> t.last_kind',
                default => '1 = 1',
            };
        }
        if ($filter['scope'] === 'global') {
            $where[] = 't.is_global = 1';
        } elseif ($filter['scope'] !== '') {
            $where[] = 't.is_global = 0 AND t.server = :server';
            $params['server'] = $filter['scope'];
        }
        $q = trim($filter['q']);
        $steamId = SteamId::parse($q);
        if ($steamId !== null) {
            $where[] = 't.steam_id = :player';
            $params['player'] = (int) $steamId;
        } elseif (preg_match('/^#?(\d{1,18})$/D', $q, $m)) {
            $where[] = '(t.id = :first OR t.last_id = :last)';
            $params += ['first' => (int) $m[1], 'last' => (int) $m[1]];
        } elseif ($q !== '') {
            $where[] = "(LOWER(t.player_name) LIKE :name ESCAPE '!' OR LOWER(t.reason) LIKE :reason ESCAPE '!')";
            $params += ['name' => Sessions::like($q), 'reason' => Sessions::like($q)];
        }

        return [implode(' AND ', $where), $params];
    }

    private function db(): Connection
    {
        return $this->settings->connection('admins');
    }
}
