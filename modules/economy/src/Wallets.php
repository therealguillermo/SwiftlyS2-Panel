<?php

declare(strict_types=1);

namespace Modules\Economy;

use App\Core\Db\{Connection, DbException};
use App\Core\Module\{Credits, ModuleSettings};
use App\Core\Support\Money;

defined('SP_ROOT') || exit;

/**
 * Economy's balances (POC §8.5). Economy keeps those of a player in memory while they play and saves what changed, so
 * adding is always safe, and taking is only while they are offline, which the caller sees to with Access\Presence.
 */
final readonly class Wallets implements Credits
{
    public const int PER_PAGE = 25;

    public function __construct(private ModuleSettings $settings)
    {
    }

    /** @return list<string> */
    public function kinds(): array
    {
        return array_values(array_unique(array_filter(
            (array) $this->settings->get('wallets'),
            static fn (mixed $w): bool => is_string($w) && $w !== '',
        )));
    }

    /** @return array<string, int> every wallet, in hundredths; without a row it holds nothing */
    public function of(string $steamId): array
    {
        $q = $this->db()->quote(...);
        $rows = $this->db()->all("SELECT wallet_kind, balance FROM {$q('balance')} WHERE steam_id = :id", ['id' => (int) $steamId]);

        return array_map(
            Money::read(...),
            array_intersect_key(array_column($rows, 'balance', 'wallet_kind'), array_flip($this->kinds())) + array_fill_keys($this->kinds(), 0),
        );
    }

    public function balance(string $steamId, string $wallet): int
    {
        return Money::read($this->db()->value(
            "SELECT balance FROM {$this->db()->quote('balance')} WHERE steam_id = :id AND wallet_kind = :wallet",
            ['id' => (int) $steamId, 'wallet' => $wallet],
        ));
    }

    public function add(string $steamId, string $wallet, int $hundredths): void
    {
        if ($this->change($steamId, $wallet, $hundredths)) {
            return;
        }
        try {
            $now = $this->now();
            $this->db()->insert(
                'balance',
                [
                    'steam_id' => (int) $steamId,
                    'wallet_kind' => $wallet,
                    'balance' => Money::sql($hundredths),
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            );
        } catch (DbException $e) {
            // Economy makes the row when a player first joins, which may be this very moment.
            $this->change($steamId, $wallet, $hundredths) || throw $e;
        }
    }

    public function take(string $steamId, string $wallet, int $hundredths): bool
    {
        return $this->change($steamId, $wallet, -$hundredths);
    }

    public function takeUpTo(string $steamId, string $wallet, int $hundredths): int
    {
        return $this->db()->transaction(function (Connection $db) use ($steamId, $wallet, $hundredths): int {
            $row = $db->lock(
                "SELECT balance FROM {$db->quote('balance')} WHERE steam_id = :id AND wallet_kind = :wallet",
                ['id' => (int) $steamId, 'wallet' => $wallet],
            );
            $taken = min($hundredths, Money::read($row['balance'] ?? 0));

            return $taken > 0 && $this->change($steamId, $wallet, -$taken) ? $taken : 0;
        });
    }

    /** @return array{rows: list<array{steamId: string, balance: int}>, total: int} those who have something, the most first */
    public function top(string $wallet, int $page, int $perPage = self::PER_PAGE): array
    {
        $from = "FROM {$this->db()->quote('balance')} WHERE wallet_kind = :wallet AND balance > 0";

        return [
            'rows' => array_map(
                static fn (array $r): array => ['steamId' => (string) $r['steam_id'], 'balance' => Money::read($r['balance'])],
                $this->db()->all(
                    "SELECT steam_id, balance $from ORDER BY balance DESC, steam_id LIMIT $perPage OFFSET " . max(0, $page - 1) * $perPage,
                    ['wallet' => $wallet],
                ),
            ),
            'total' => (int) $this->db()->value("SELECT COUNT(*) $from", ['wallet' => $wallet]),
        ];
    }

    /**
     * One statement, so two changes at once both count. False without a row, or when it would leave less than nothing.
     * SQLite keeps the column as a float, hence the rounding.
     *
     * @phpstan-impure
     */
    private function change(string $steamId, string $wallet, int $hundredths): bool
    {
        $q = $this->db()->quote(...);
        [$sign, $enough] = $hundredths < 0 ? ['-', ' AND balance >= CAST(:least AS DECIMAL(18,2))'] : ['+', ''];
        $amount = Money::sql(abs($hundredths));

        return $this->db()->execute(
            "UPDATE {$q('balance')} SET balance = ROUND(balance $sign CAST(:amount AS DECIMAL(18,2)), 2), updated_at = :now WHERE steam_id = :id AND wallet_kind = :wallet$enough",
            ['amount' => $amount, 'now' => $this->now(), 'id' => (int) $steamId, 'wallet' => $wallet] + ($enough === '' ? [] : ['least' => $amount]),
        ) > 0;
    }

    /** UTC, as Economy writes it. */
    private function now(): string
    {
        return gmdate('Y-m-d H:i:s');
    }

    private function db(): Connection
    {
        return $this->settings->connection('economy');
    }
}
