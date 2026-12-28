<?php

declare(strict_types=1);

namespace Modules\Vipcore;

use App\Core\Db\Connection;
use App\Core\I18n\Refusal;
use App\Core\Module\ModuleSettings;
use App\Core\Support\{SteamId, Time};
use InvalidArgumentException;

defined('SP_ROOT') || exit;

/**
 * vip_users as VipService reads and writes it (POC §8.4). A player's rows are stored under their AccountID or, older
 * ones, under their SteamID64: both are read, a row that exists keeps its form, and a new one gets the AccountID.
 */
final class Grants
{
    public const int PER_PAGE = 25;

    private const int STEAM_BASE = 76561197960265728;

    /** @var array<int, string>|null */
    private ?array $servers = null;

    public function __construct(private readonly ModuleSettings $settings, private readonly Groups $groups)
    {
    }

    /** @return list<Grant> what a player has now, the one that counts first: by weight, then a server's own before one for all */
    public function of(string $steamId): array
    {
        $q = $this->db()->quote(...);
        $rows = $this->db()->all("SELECT * FROM {$q('vip_users')} WHERE account_id IN (:account, :steam)", self::ids($steamId));
        $grants = [];
        foreach (array_map(self::read(...), $rows) as $grant) {
            $key = "$grant->server " . Groups::fold($grant->group);
            $other = $grants[$key] ?? null;
            // Old rows can hold one grant in both forms; the longer one counts.
            if ($grant->isActive() && ($other === null || $grant->expires === 0 || ($other->expires !== 0 && $grant->expires > $other->expires))) {
                $grants[$key] = $grant;
            }
        }
        usort($grants, fn (Grant $a, Grant $b): int => $this->groups->weight($b->group) <=> $this->groups->weight($a->group)
            ?: $a->isGlobal() <=> $b->isGlobal()
            ?: Groups::fold($a->group) <=> Groups::fold($b->group));

        return $grants;
    }

    /** @return list<Grant> those that count on the website: on one server and those for all, or on any */
    public function counting(string $steamId): array
    {
        $only = $this->settings->int('server');

        return $only === 0 ? $this->of($steamId) : array_values(array_filter(
            $this->of($steamId),
            static fn (Grant $g): bool => $g->isGlobal() || $g->server === $only,
        ));
    }

    /**
     * @param array{q: string, group: string} $filter
     * @return array{rows: list<Grant>, total: int}
     */
    public function page(array $filter, int $page): array
    {
        $q = $this->db()->quote(...);
        [$where, $params] = ['(expires = 0 OR expires > :now)', ['now' => self::now()]];
        $steamId = SteamId::parse($filter['q']);
        if ($steamId !== null) {
            $where .= ' AND account_id IN (:account, :steam)';
            $params += self::ids($steamId);
        } elseif (trim($filter['q']) !== '') {
            $where .= " AND LOWER(name) LIKE :name ESCAPE '!'";
            $params['name'] = '%' . strtr(mb_strtolower(trim($filter['q'])), ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        }
        if ($filter['group'] !== '') {
            $where .= " AND LOWER({$q('group')}) = :group";
            $params['group'] = Groups::fold($filter['group']);
        }

        return [
            'rows' => array_map(
                self::read(...),
                $this->db()->all(
                    "SELECT * FROM {$q('vip_users')} WHERE $where ORDER BY granted DESC, account_id DESC, sid, {$q('group')} LIMIT " . self::PER_PAGE . ' OFFSET ' . max(0, $page - 1) * self::PER_PAGE,
                    $params,
                ),
            ),
            'total' => (int) $this->db()->value("SELECT COUNT(*) FROM {$q('vip_users')} WHERE $where", $params),
        ];
    }

    /** @return array<string, int> folded group => players who have it now */
    public function counts(): array
    {
        $q = $this->db()->quote(...);
        $rows = $this->db()->all(
            "SELECT LOWER({$q('group')}) AS name, COUNT(DISTINCT CASE WHEN account_id >= :base THEN account_id - :offset ELSE account_id END) AS n
               FROM {$q('vip_users')} WHERE expires = 0 OR expires > :now GROUP BY LOWER({$q('group')})",
            ['base' => self::STEAM_BASE, 'offset' => self::STEAM_BASE, 'now' => self::now()],
        );

        return array_map(intval(...), array_column($rows, 'n', 'name'));
    }

    /** @return array<int, string> serverId => address */
    public function servers(): array
    {
        if ($this->servers === null) {
            $this->servers = [];
            $q = $this->db()->quote(...);
            foreach ($this->db()->all("SELECT {$q('serverId')}, {$q('serverIp')}, port FROM {$q('vip_servers')} ORDER BY {$q('serverId')}") as $row) {
                $this->servers[(int) $row['serverId']] = "$row[serverIp]:$row[port]";
            }
        }

        return $this->servers;
    }

    /**
     * Gives a group, or more time in one the player has: what is left is added to it, as AddVip does.
     *
     * @param int $server a serverId; 0 for all servers
     * @param int $seconds 0 is permanent
     * @throws InvalidArgumentException with the reason it is refused
     */
    public function give(string $steamId, string $name, string $group, int $server, int $seconds): Grant
    {
        $known = $this->groups->all();
        $group = $known[Groups::fold(trim($group))]['name'] ?? trim($group);
        if ($group === '' || mb_strlen($group) > 64 || ($known !== [] && !isset($known[Groups::fold($group)]))) {
            throw new Refusal('vipcore.no.group');
        }
        if ($server !== 0 && !isset($this->servers()[$server])) {
            throw new Refusal('vipcore.no.where');
        }

        return $this->db()->transaction(function (Connection $db) use ($steamId, $name, $group, $server, $seconds): Grant {
            $q = $db->quote(...);
            $held = $db->lock(
                "SELECT * FROM {$q('vip_users')} WHERE account_id IN (:account, :steam) AND sid = :sid AND LOWER({$q('group')}) = :group ORDER BY CASE WHEN expires = 0 THEN 0 ELSE 1 END, expires DESC LIMIT 1",
                self::ids($steamId) + ['sid' => $server, 'group' => Groups::fold($group)],
            );
            $now = self::now();
            $expires = (int) ($held['expires'] ?? 0);
            if ($held !== null && $expires === 0 && $seconds !== 0) {
                throw new Refusal('vipcore.no.forever', ['group' => (string) $held['group']]);
            }
            $isRunning = $held !== null && ($expires === 0 || $expires > $now);
            $row = [
                'account_id' => (int) ($held['account_id'] ?? SteamId::accountId($steamId)),
                'sid' => $server,
                'group' => (string) ($held['group'] ?? $group),
                'name' => self::plain($name),
                'lastvisit' => $now,
                'expires' => $seconds === 0 ? 0 : max($expires, $now) + $seconds,
                'granted' => $isRunning && (int) $held['granted'] > 0 ? (int) $held['granted'] : $now,
            ];
            $db->upsert('vip_users', $row, ['account_id', 'sid', 'group']);

            return self::read($row);
        });
    }

    /**
     * Takes a group away, in both forms the player may have it.
     *
     * @return list<Grant> what they had
     */
    public function remove(string $steamId, string $group, int $server): array
    {
        return $this->db()->transaction(static function (Connection $db) use ($steamId, $group, $server): array {
            $q = $db->quote(...);
            $from = "FROM {$q('vip_users')} WHERE account_id IN (:account, :steam) AND sid = :sid AND LOWER({$q('group')}) = :group";
            $which = self::ids($steamId) + ['sid' => $server, 'group' => Groups::fold($group)];
            $had = $db->all("SELECT * $from", $which);
            $db->execute("DELETE $from", $which);

            return array_map(self::read(...), $had);
        });
    }

    /** @return array{account: int, steam: int} */
    private static function ids(string $steamId): array
    {
        return ['account' => SteamId::accountId($steamId), 'steam' => (int) $steamId];
    }

    /** @param array<string, mixed> $row */
    private static function read(array $row): Grant
    {
        $id = (int) $row['account_id'];

        return new Grant(
            (string) ($id < self::STEAM_BASE ? $id + self::STEAM_BASE : $id),
            (string) $row['name'],
            (string) $row['group'],
            (int) $row['sid'],
            (int) $row['expires'],
            (int) $row['granted'],
        );
    }

    /** The name column is utf8mb3 in MySQL and MariaDB, which refuse emoji. VIPCore writes the real name at the next visit. */
    private static function plain(string $name): string
    {
        $name = trim((string) preg_replace('/[\x{10000}-\x{10FFFF}]/u', '', $name));

        return $name === '' ? 'unknown' : mb_substr($name, 0, 64);
    }

    private static function now(): int
    {
        return intdiv(Time::nowMs(), 1000);
    }

    private function db(): Connection
    {
        return $this->settings->connection('vipcore');
    }
}
