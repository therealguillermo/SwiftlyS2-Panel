<?php

declare(strict_types=1);

namespace Modules\Shop;

use App\Core\Db\Connection;
use App\Core\Module\ModuleSettings;
use App\Core\Support\{Log, Money, SteamId};
use Throwable;

defined('SP_ROOT') || exit;

/**
 * shopcore_ledger, which ShopCore fills when its Ledger.Persistence is on.
 *
 * @phpstan-type Entry array{time: int, steamId: string, name: string, action: string, amount: int, balance: int, item: string, web: bool, count: int}
 */
final readonly class Ledger
{
    public const int PER_PAGE = 50;
    public const array ACTIONS = ['purchase', 'sell', 'credits_add', 'credits_subtract'];

    /** No slot in the game has it: this is how a row from the website is told apart. */
    private const int WEB = -1;

    /** Shop_Rewards writes a row for every kill; a player's own list shows a streak of them as one. */
    private const int STREAK_SECONDS = 900;

    public function __construct(private ModuleSettings $settings, private Log $log)
    {
    }

    public function isKept(): bool
    {
        return $this->settings->get('ledger') === true;
    }

    /** What happened has happened: a row that cannot be written is logged and does not undo it. */
    public function record(string $steamId, string $name, string $action, int $amount, int $balance, ?Item $item = null): void
    {
        if (!$this->isKept()) {
            return;
        }
        try {
            $this->db()->insert('shopcore_ledger', [
                'TimestampUnixSeconds' => time(),
                'SteamId' => (int) $steamId,
                'PlayerId' => self::WEB,
                'PlayerName' => mb_substr((string) preg_replace('/[\x{10000}-\x{10FFFF}]/u', '', $name), 0, 128) ?: $steamId,
                'Action' => $action,
                'Amount' => Money::sql($amount),
                'BalanceAfter' => Money::sql($balance),
                'ItemId' => $item?->id,
                'ItemDisplayName' => $item?->name,
            ]);
        } catch (Throwable $e) {
            $this->log->error("shop: a $action of $steamId is not in shopcore_ledger", $e);
        }
    }

    /** @return list<Entry> a player's latest, the newest first */
    public function of(string $steamId, int $limit = 200): array
    {
        $entries = [];
        $last = null;
        foreach ($this->isKept() ? $this->rows("WHERE {$this->db()->quote('SteamId')} = :id", ['id' => (int) $steamId], $limit, 0) : [] as $entry) {
            $isReward = $entry['action'] === 'credits_add' && !$entry['web'];
            if ($last !== null && $isReward && $last['action'] === 'credits_add' && !$last['web'] && $last['time'] - $entry['time'] <= self::STREAK_SECONDS) {
                $last['amount'] += $entry['amount'];
                $last['count']++;
                continue;
            }
            if ($last !== null) {
                $entries[] = $last;
            }
            $last = $entry;
        }
        if ($last !== null) {
            $entries[] = $last;
        }

        return $entries;
    }

    /** @return array{purchases: int, spent: int, given: int, web: int} since then, amounts in hundredths of a credit */
    public function figures(int $since): array
    {
        [$q, $web] = [$this->db()->quote(...), self::WEB];
        $out = ['purchases' => 0, 'spent' => 0, 'given' => 0, 'web' => 0];
        foreach ($this->isKept() ? $this->db()->all(
            "SELECT {$q('Action')} AS action, COUNT(*) AS n, SUM({$q('Amount')}) AS amount, SUM(CASE WHEN {$q('PlayerId')} = $web THEN 1 ELSE 0 END) AS web
               FROM {$q('shopcore_ledger')} WHERE {$q('TimestampUnixSeconds')} > :since GROUP BY {$q('Action')}",
            ['since' => $since],
        ) : [] as $r) {
            $out['web'] += (int) $r['web'];
            if ($r['action'] === 'purchase') {
                [$out['purchases'], $out['spent']] = [(int) $r['n'], Money::read($r['amount'])];
            } elseif ($r['action'] === 'credits_add') {
                $out['given'] = Money::read($r['amount']);
            }
        }

        return $out;
    }

    /**
     * @param string $query a SteamID, or part of a player's name or an item
     * @return array{rows: list<Entry>, hasMore: bool} everyone's; counting them all would read the whole table
     */
    public function page(string $action, int $page, string $query = '', bool $isWebOnly = false): array
    {
        if (!$this->isKept()) {
            return ['rows' => [], 'hasMore' => false];
        }
        $q = $this->db()->quote(...);
        $only = $params = [];
        if (in_array($action, self::ACTIONS, true)) {
            [$only[], $params['action']] = ["{$q('Action')} = :action", $action];
        }
        if ($isWebOnly) {
            $only[] = "{$q('PlayerId')} = " . self::WEB;
        }
        $steamId = SteamId::parse($query);
        if ($steamId !== null) {
            [$only[], $params['id']] = ["{$q('SteamId')} = :id", (int) $steamId];
        } elseif ($query !== '') {
            $only[] = '(' . implode(
                ' OR ',
                array_map(static fn (string $c): string => "LOWER({$q($c)}) LIKE :$c ESCAPE '!'", ['PlayerName', 'ItemId', 'ItemDisplayName']),
            ) . ')';
            $params += array_fill_keys(
                ['PlayerName', 'ItemId', 'ItemDisplayName'],
                '%' . strtr(mb_strtolower($query), ['!' => '!!', '%' => '!%', '_' => '!_']) . '%',
            );
        }
        $rows = $this->rows($only === [] ? '' : 'WHERE ' . implode(' AND ', $only), $params, self::PER_PAGE + 1, max(0, $page - 1) * self::PER_PAGE);

        return ['rows' => array_slice($rows, 0, self::PER_PAGE), 'hasMore' => count($rows) > self::PER_PAGE];
    }

    /**
     * @param array<string, scalar|null> $params
     * @return list<Entry>
     */
    private function rows(string $where, array $params, int $limit, int $offset): array
    {
        $q = $this->db()->quote(...);

        return array_map(static fn (array $r): array => [
            'time' => (int) $r['TimestampUnixSeconds'],
            'steamId' => (string) $r['SteamId'],
            'name' => (string) $r['PlayerName'],
            'action' => (string) $r['Action'],
            'amount' => Money::read($r['Amount']),
            'balance' => Money::read($r['BalanceAfter']),
            'item' => (string) ($r['ItemDisplayName'] ?? $r['ItemId'] ?? ''),
            'web' => (int) $r['PlayerId'] === self::WEB,
            'count' => 1,
        ], $this->db()->all("SELECT * FROM {$q('shopcore_ledger')} $where ORDER BY {$q('TimestampUnixSeconds')} DESC, {$q('Id')} DESC LIMIT $limit OFFSET $offset", $params));
    }

    private function db(): Connection
    {
        return $this->settings->connection('ledger');
    }
}
