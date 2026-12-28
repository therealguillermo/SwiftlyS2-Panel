<?php

declare(strict_types=1);

namespace Modules\Ranks;

use App\Core\Db\{Connection, ProbeResult, SchemaProbe};
use App\Core\Support\Time;

defined('SP_ROOT') || exit;

/**
 * One ladder's tables, ranked with the SQL of the plugin's PlayerStore.Ranking(): the current season is the player
 * table alone, a closed one is history plus the player rows still tagged with it, and all time sums both.
 */
final class Leaderboard
{
    public const int PER_PAGE = 25;
    public const array SORTS = ['points', 'kills', 'playtime'];
    public const string ALL_TIME = 'all';

    private const array FIGURES = [
        'points',
        'kills',
        'deaths',
        'assists',
        'round_wins',
        'round_losses',
        'match_wins',
        'match_losses',
        'bombs_planted',
        'bombs_defused',
        'headshots',
        'hits',
        'misses',
        'playtime',
    ];

    private ?int $current = null;

    /** @var list<int>|null */
    private ?array $periods = null;

    public function __construct(private readonly Connection $db, public readonly Ladder $ladder)
    {
    }

    /** The season being played: the newest that any player row carries. */
    public function current(): int
    {
        return $this->current ??= (int) $this->db->value("SELECT MAX(period) FROM {$this->players()}");
    }

    /** @return list<int> every season someone holds figures in, newest first */
    public function periods(): array
    {
        if ($this->periods === null) {
            $rows = $this->db->all("SELECT period FROM {$this->players()} GROUP BY period UNION SELECT period FROM {$this->history()} GROUP BY period");
            $this->periods = array_map(intval(...), array_column($rows, 'period'));
            rsort($this->periods);
        }

        return $this->periods;
    }

    /**
     * The plugin's names: "Before seasons", a season of exactly one calendar month by that month, any other by its
     * first day. When the current one ends is not in the database, so there its first day decides.
     *
     * @return array{string, array<string, string>} a text key and its values; the month's name is a key too
     */
    public function label(int $period): array
    {
        if ($period === 0) {
            return ['ranks.season.initial', []];
        }
        $start = Time::fromSeconds($period);
        $later = array_filter($this->periods(), static fn (int $p): bool => $p > $period);
        $isMonth = $start->format('j H:i:s') === '1 00:00:00' && ($later === [] || min($later) === $start->modify('+1 month')->getTimestamp());

        return $isMonth
            ? ['ranks.season.month', ['month' => 'ranks.month.' . $start->format('n'), 'year' => $start->format('Y')]]
            : ['ranks.season.from', ['date' => $start->format('Y-m-d')]];
    }

    /** @return list<array<string, int|string>> */
    public function page(int|string $period, string $sort, int $page, int $size = self::PER_PAGE): array
    {
        $by = in_array($sort, self::SORTS, true) ? $sort : 'points';
        [$sql, $params] = $this->ranking($period);

        return array_map(self::row(...), $this->db->all(
            "SELECT r.* FROM ($sql) r ORDER BY r.$by DESC, r.steam_id ASC LIMIT $size OFFSET " . max(0, $page - 1) * $size,
            $params,
        ));
    }

    public function total(int|string $period): int
    {
        [$sql, $params] = $this->ranking($period);

        return (int) $this->db->value("SELECT COUNT(*) FROM ($sql) r", $params);
    }

    /** @return array<string, int|string>|null */
    public function player(string $steamId, int|string $period): ?array
    {
        [$sql, $params] = $this->ranking($period);
        $row = $this->db->one("SELECT r.* FROM ($sql) r WHERE r.steam_id = :id", $params + ['id' => (int) $steamId]);

        return $row === null ? null : self::row($row);
    }

    /** One more than the number of players who hold more, so equals share a position. */
    public function position(int $own, int|string $period, string $sort): int
    {
        $by = in_array($sort, self::SORTS, true) ? $sort : 'points';
        [$sql, $params] = $this->ranking($period);

        return 1 + (int) $this->db->value("SELECT COUNT(*) FROM ($sql) r WHERE r.$by > :own", $params + ['own' => $own]);
    }

    /** @return list<array<string, int|string>> a player's seasons, newest first */
    public function seasons(string $steamId): array
    {
        $columns = $this->columns();

        return array_map(self::row(...), $this->db->all(
            "SELECT $columns, period FROM {$this->players()} WHERE steam_id = :id
             UNION ALL SELECT $columns, period FROM {$this->history()} WHERE steam_id = :same ORDER BY period DESC",
            ['id' => (int) $steamId, 'same' => (int) $steamId],
        ));
    }

    /** @return list<int> how many players are in each tier, lowest first */
    public function distribution(int|string $period): array
    {
        [$sql, $params] = $this->ranking($period);
        $sums = [];
        foreach ($this->ladder->tiers->all as $i => $tier) {
            $next = $this->ladder->tiers->all[$i + 1] ?? null;
            $in = array_filter([$i === 0 ? null : "r.rank_points >= {$tier['points']}", $next === null ? null : "r.rank_points < {$next['points']}"]);
            $sums[] = 'SUM(CASE WHEN ' . ($in === [] ? '1 = 1' : implode(' AND ', $in)) . " THEN 1 ELSE 0 END) AS t$i";
        }

        return array_map(intval(...), array_values($this->db->one('SELECT ' . implode(', ', $sums) . " FROM ($sql) r", $params) ?? []));
    }

    /**
     * What Ranks_EloPoints adds: the exact rating, of which points holds the rounded value.
     *
     * @param list<string> $steamIds
     * @return array<array-key, array{rating: float, matches: int, abandons: int}> by SteamID
     */
    public function ratings(array $steamIds): array
    {
        if ($steamIds === [] || !$this->has('ranks_elopoints', ['steam_id', 'rating', 'matches', 'abandons'])) {
            return [];
        }
        $out = [];
        foreach ($this->db->all("SELECT steam_id, rating, matches, abandons FROM {$this->name('ranks_elopoints')} WHERE steam_id IN (" . self::ids($steamIds) . ')') as $r) {
            $out[(string) $r['steam_id']] = ['rating' => (float) $r['rating'], 'matches' => (int) $r['matches'], 'abandons' => (int) $r['abandons']];
        }

        return $out;
    }

    /** Whether these servers run Ranks_CustomCombos. */
    public function hasCombos(): bool
    {
        return $this->has('ranks_combos', ['steam_id', 'combo_key', 'count']);
    }

    /** @return array<string, int> how often a player landed each, by key, most first */
    public function combos(string $steamId): array
    {
        $count = $this->db->quote('count');

        return array_map(intval(...), array_column($this->db->all(
            "SELECT combo_key, $count AS landed FROM {$this->name('ranks_combos')} WHERE steam_id = :id AND $count > 0 ORDER BY $count DESC, combo_key",
            ['id' => (int) $steamId],
        ), 'landed', 'combo_key'));
    }

    /** Whether these servers run Ranks_WeaponStats. */
    public function hasWeapons(): bool
    {
        return $this->has('ranks_weapon_stats', ['steam_id', 'weapon', 'shots', 'hits', 'misses', 'damage', 'kills', 'headshots'])
            && $this->has('ranks_hit_stats', ['steam_id', 'hitgroup', 'hits']);
    }

    /** @return list<array{weapon: string, shots: int, hits: int, misses: int, damage: int, kills: int, headshots: int}> of all time */
    public function weapons(string $steamId): array
    {
        return array_map(static fn (array $r): array => [
            'weapon' => (string) $r['weapon'], 'shots' => (int) $r['shots'], 'hits' => (int) $r['hits'], 'misses' => (int) $r['misses'],
            'damage' => (int) $r['damage'], 'kills' => (int) $r['kills'], 'headshots' => (int) $r['headshots'],
        ], $this->db->all(
            "SELECT weapon, shots, hits, misses, damage, kills, headshots FROM {$this->name('ranks_weapon_stats')} WHERE steam_id = :id ORDER BY kills DESC, damage DESC",
            ['id' => (int) $steamId],
        ));
    }

    /** @return array<int, int> hits by HitGroup_t, most first */
    public function hitGroups(string $steamId): array
    {
        $rows = $this->db->all(
            "SELECT hitgroup, hits FROM {$this->name('ranks_hit_stats')} WHERE steam_id = :id AND hits > 0 ORDER BY hits DESC",
            ['id' => (int) $steamId],
        );

        return array_map(intval(...), array_column($rows, 'hits', 'hitgroup'));
    }

    /**
     * @param list<string> $steamIds
     * @return array<array-key, string>
     */
    public function names(array $steamIds): array
    {
        return $steamIds === [] ? [] : array_column(
            $this->db->all("SELECT steam_id, name FROM {$this->players()} WHERE steam_id IN (" . self::ids($steamIds) . ')'),
            'name',
            'steam_id',
        );
    }

    /** @return list<array{string, string}> */
    public function search(string $query): array
    {
        $like = '%' . strtr(mb_strtolower($query), ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';

        return array_map(
            static fn (array $r): array => [(string) $r['steam_id'], (string) $r['name']],
            $this->db->all(
                "SELECT steam_id, name FROM {$this->players()} WHERE LOWER(name) LIKE :name ESCAPE '!' ORDER BY last_seen DESC LIMIT 50",
                ['name' => $like],
            ),
        );
    }

    /**
     * One row per player. rank_points decide the tier: all time they are the current season's, as in the plugin.
     *
     * @return array{string, array<string, int>}
     */
    private function ranking(int|string $period): array
    {
        $columns = $this->columns() . ', points AS rank_points';
        if ($period === self::ALL_TIME) {
            $start = $this->ladder->startPoints;
            $sums = implode(
                ', ',
                array_map(
                    static fn (string $c): string => $c === 'points' ? "SUM(points - ($start)) + ($start) AS points" : "SUM($c) AS $c",
                    self::FIGURES,
                ),
            );
            $totals = implode(', ', array_map(static fn (string $c): string => "a.$c", self::FIGURES));
            $figures = $this->columns();

            return ["SELECT a.steam_id, p.name, $totals, p.points AS rank_points
                FROM (SELECT steam_id, $sums FROM (SELECT $figures FROM {$this->history()} UNION ALL SELECT $figures FROM {$this->players()}) u GROUP BY steam_id) a
                JOIN {$this->players()} p ON p.steam_id = a.steam_id", []];
        }
        $season = (int) $period;
        if ($season === $this->current()) {
            return ["SELECT $columns FROM {$this->players()} WHERE period = :period", ['period' => $season]];
        }

        return [
            "SELECT $columns FROM {$this->history()} WHERE period = :period UNION ALL SELECT $columns FROM {$this->players()} WHERE period = :same",
            ['period' => $season, 'same' => $season],
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, int|string>
     */
    private static function row(array $row): array
    {
        $out = ['steam_id' => (string) $row['steam_id'], 'name' => (string) $row['name']];
        foreach (array_diff_key($row, $out) as $key => $value) {
            $out[$key] = (int) $value;
        }

        return $out;
    }

    private function columns(): string
    {
        return 'steam_id, name, ' . implode(', ', self::FIGURES);
    }

    /** @param non-empty-list<string> $columns */
    private function has(string $table, array $columns): bool
    {
        // Not being able to tell is not "no": the query that follows then fails, and the panel says it is unavailable.
        return (new SchemaProbe())->table($this->db, $this->ladder->table($table), $columns) !== ProbeResult::Unusable;
    }

    /** @param list<string> $steamIds */
    private static function ids(array $steamIds): string
    {
        return implode(', ', array_map(intval(...), $steamIds));
    }

    private function players(): string
    {
        return $this->name('ranks_players');
    }

    private function history(): string
    {
        return $this->name('ranks_players_history');
    }

    private function name(string $table): string
    {
        return $this->db->quote($this->ladder->table($table));
    }
}
