<?php

declare(strict_types=1);

namespace Modules\Playtime;

use App\Core\Db\Connection;
use App\Core\Module\ModuleSettings;

defined('SP_ROOT') || exit;

/** The only class that knows the plugin's table. The plugin writes last_seen (Unix seconds) on join, every minute and on leave. */
final readonly class Players
{
    /** Two missed minutes and the half minute that plugins take to save a player who left. */
    private const int ONLINE_SECONDS = 150;

    public function __construct(private ModuleSettings $settings)
    {
    }

    /** @return list<array{steamId: string, name: string, minutes: int}> the most first */
    public function top(int $page): array
    {
        $perPage = $this->settings->int('perPage');
        $offset = max(0, $page - 1) * $perPage;

        return array_map(
            // A SteamID is text in PHP and an integer only for the database.
            static fn (array $r): array => ['steamId' => (string) $r['steam_id'], 'name' => (string) $r['name'], 'minutes' => (int) $r['minutes']],
            $this->db()->all("SELECT steam_id, name, minutes FROM playtime_players ORDER BY minutes DESC, steam_id LIMIT $perPage OFFSET $offset"),
        );
    }

    public function pages(): int
    {
        return max(1, (int) ceil($this->count() / max(1, $this->settings->int('perPage'))));
    }

    public function count(): int
    {
        return (int) $this->db()->value('SELECT COUNT(*) FROM playtime_players');
    }

    public function minutes(string $steamId): int
    {
        return (int) $this->db()->value('SELECT minutes FROM playtime_players WHERE steam_id = :id', ['id' => (int) $steamId]);
    }

    /**
     * @param array<array-key, string> $steamIds
     * @return array<array-key, string>
     */
    public function names(array $steamIds): array
    {
        $ids = implode(', ', array_map(intval(...), $steamIds));

        return $ids === '' ? [] : array_column(
            $this->db()->all("SELECT steam_id, name FROM playtime_players WHERE steam_id IN ($ids)"),
            'name',
            'steam_id',
        );
    }

    public function isOnline(string $steamId, int $now): bool
    {
        return (int) $this->db()->value(
            'SELECT last_seen FROM playtime_players WHERE steam_id = :id',
            ['id' => (int) $steamId],
        ) > $now - self::ONLINE_SECONDS;
    }

    public function reset(string $steamId): bool
    {
        return $this->db()->execute('UPDATE playtime_players SET minutes = 0 WHERE steam_id = :id AND minutes > 0', ['id' => (int) $steamId]) > 0;
    }

    private function db(): Connection
    {
        return $this->settings->connection('playtime');
    }
}
