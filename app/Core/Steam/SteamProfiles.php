<?php

declare(strict_types=1);

namespace App\Core\Steam;

use App\Core\Db\{Connection, PanelTables};
use App\Core\Settings;
use App\Core\Support\{HttpClient, SteamId, Time};
use RuntimeException;

defined('SP_ROOT') || exit;

/**
 * Names and avatars from the Steam Web API, kept in sp_steam_profiles (POC §9.1). Pages only read that table: whoever
 * is missing from it is queued, and the scheduler asks Steam. Without a key everything here is empty and nothing is sent.
 */
final readonly class SteamProfiles
{
    private const string API = 'https://api.steampowered.com/ISteamUser';

    /** Steam's own limit for one call. */
    private const int BATCH = 100;

    private const int BATCHES = 5;

    private const int FRESH_SECONDS = 86_400;

    /** Marks one that Steam has not been asked about. */
    private const string NEVER = '1970-01-02 00:00:00';

    public function __construct(private Connection $db, private PanelTables $tables, private Settings $settings, private HttpClient $http)
    {
    }

    public function hasKey(): bool
    {
        return $this->key() !== '';
    }

    /**
     * @param array<array-key, mixed> $steamIds
     * @return array<array-key, string> SteamID => name, for those that are known
     */
    public function names(array $steamIds): array
    {
        return $this->hasKey() ? array_filter(array_map(static fn (array $p): string => $p['name'], $this->read($steamIds))) : [];
    }

    /**
     * For the players a page shows; those not known yet are queued.
     *
     * @param array<array-key, mixed> $steamIds
     * @return array<array-key, string> SteamID => avatar hash
     */
    public function avatars(array $steamIds): array
    {
        if (!$this->hasKey()) {
            return [];
        }
        $known = $this->read($steamIds);
        foreach (array_slice(array_diff(self::ids($steamIds), array_keys($known)), 0, self::BATCH) as $id) {
            $this->store((string) $id, '', null, self::NEVER);
        }

        return array_filter(array_map(static fn (array $p): ?string => $p['avatar'], $known));
    }

    /** The scheduler's part: those that waited longest. */
    public function refreshOldest(): void
    {
        if (!$this->hasKey()) {
            return;
        }
        $rows = $this->db->all(
            "SELECT steam_id FROM {$this->t('steam_profiles')} WHERE fetched_at < :old ORDER BY fetched_at LIMIT :most",
            ['old' => Time::now(-self::FRESH_SECONDS), 'most' => self::BATCH * self::BATCHES],
        );
        $this->refresh(array_column($rows, 'steam_id'));
    }

    /**
     * @param array<array-key, mixed> $steamIds
     * @throws RuntimeException when Steam does not answer
     */
    public function refresh(array $steamIds, int $timeout = 10): void
    {
        foreach (array_chunk(self::ids($steamIds), self::BATCH) as $ids) {
            $found = $this->ask($this->key(), $ids, $timeout);
            foreach ($ids as $id) {
                // An account that is gone counts as asked too, or it would be asked about for ever.
                [$name, $avatar] = $found[$id] ?? ['', null];
                $this->store($id, $name, $avatar, Time::now());
            }
            foreach ($this->db->all("SELECT steam_id FROM {$this->t('users')} WHERE steam_id IN (" . implode(', ', $ids) . ')') as $row) {
                if (isset($found[$id = (string) $row['steam_id']])) {
                    $this->db->execute(
                        "UPDATE {$this->t('users')} SET persona_name = :name, avatar_hash = :avatar WHERE steam_id = :id",
                        ['name' => $found[$id][0], 'avatar' => $found[$id][1], 'id' => (int) $id],
                    );
                }
            }
        }
    }

    /** Whether Steam refuses this key. An outage is no reason to refuse it. */
    public function refuses(string $key): bool
    {
        try {
            $this->ask($key, ['76561197960287930'], 5);
        } catch (RuntimeException $e) {
            return in_array($e->getCode(), [401, 403], true);
        }

        return false;
    }

    /** The SteamID behind steamcommunity.com/id/<name>, or null. */
    public function resolve(string $name): ?string
    {
        if (!$this->hasKey() || !preg_match('/^[A-Za-z0-9_-]{2,32}$/D', $name)) {
            return null;
        }
        $answer = json_decode(
            $this->http->fetch(self::API . '/ResolveVanityURL/v1/?' . http_build_query(['key' => $this->key(), 'vanityurl' => $name]), timeout: 5),
            true,
        );
        $id = is_array($answer) ? ($answer['response']['steamid'] ?? null) : null;

        return is_string($id) && SteamId::isValid($id) ? $id : null;
    }

    /**
     * @param list<string> $ids
     * @return array<array-key, array{string, ?string}> SteamID => name and avatar hash
     */
    private function ask(string $key, array $ids, int $timeout): array
    {
        $answer = json_decode(
            $this->http->fetch(
                self::API . '/GetPlayerSummaries/v2/?' . http_build_query(['key' => $key, 'steamids' => implode(',', $ids)]),
                timeout: $timeout,
            ),
            true,
        );
        $players = is_array($answer) ? ($answer['response']['players'] ?? null) : null;
        if (!is_array($players)) {
            throw new RuntimeException('Steam sent something other than a list of players.');
        }
        $found = [];
        foreach ($players as $player) {
            if (is_array($player) && is_string($player['steamid'] ?? null) && is_string($player['personaname'] ?? null)) {
                $hash = $player['avatarhash'] ?? null;
                $found[$player['steamid']] = [
                    mb_substr(mb_scrub($player['personaname']), 0, 128),
                    is_string($hash) && preg_match('/^[0-9a-f]{40}$/D', $hash) ? $hash : null,
                ];
            }
        }

        return $found;
    }

    /**
     * @param array<array-key, mixed> $steamIds
     * @return array<array-key, array{name: string, avatar: ?string}>
     */
    private function read(array $steamIds): array
    {
        $known = [];
        foreach (array_chunk(self::ids($steamIds), 500) as $ids) {
            foreach ($this->db->all("SELECT steam_id, persona_name, avatar_hash FROM {$this->t('steam_profiles')} WHERE steam_id IN (" . implode(', ', $ids) . ')') as $row) {
                $known[(string) $row['steam_id']] = [
                    'name' => (string) $row['persona_name'],
                    'avatar' => $row['avatar_hash'] === null ? null : (string) $row['avatar_hash'],
                ];
            }
        }

        return $known;
    }

    private function store(string $steamId, string $name, ?string $avatar, string $at): void
    {
        $this->db->upsert(
            $this->tables->name('steam_profiles'),
            ['steam_id' => (int) $steamId, 'persona_name' => $name, 'avatar_hash' => $avatar, 'fetched_at' => $at],
            ['steam_id'],
        );
    }

    /**
     * Only digits come out of here, so they can stand in a query.
     *
     * @param array<array-key, mixed> $steamIds
     * @return list<string>
     */
    private static function ids(array $steamIds): array
    {
        return array_values(array_unique(array_filter(
            array_map(static fn (mixed $id): string => is_scalar($id) ? (string) $id : '', $steamIds),
            SteamId::isValid(...),
        )));
    }

    private function key(): string
    {
        return $this->settings->string('steam', 'api_key');
    }

    private function t(string $table): string
    {
        return $this->db->quote($this->tables->name($table));
    }
}
