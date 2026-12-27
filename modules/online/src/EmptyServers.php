<?php

declare(strict_types=1);

namespace Modules\Online;

use App\Core\Module\ModuleSettings;
use App\Core\Query\A2S;
use App\Core\Support\Cache;

defined('SP_ROOT') || exit;

/**
 * Whether every game server is empty, and has been for as long as plugins take to save who left. A server tells how
 * many play and not their SteamIDs, so with anyone on, nothing is known about anybody.
 */
final class EmptyServers
{
    private const string KEY = 'online.empty';

    /** As long as Admins' sessions are given: Economy saves a player on the way out. */
    private const int SAVING_SECONDS = 30;

    /** Two looks further apart than this say nothing about the time between them. */
    private const int GAP_SECONDS = 120;

    /** Page after page need not ask again; nobody loads into a game faster. */
    private const int FRESH_SECONDS = 3;

    public function __construct(private readonly ModuleSettings $settings, private readonly A2S $a2s, private readonly Cache $cache)
    {
    }

    public function areEmpty(int $now): bool
    {
        [$servers, $wrong] = self::read($this->settings->get('servers'));
        if ($servers === [] || $wrong !== []) {
            return false;
        }
        $last = $this->cache->last(self::KEY);
        $isSame = is_array($last) && ($last['servers'] ?? null) === $servers && is_int($last['at'] ?? null) && $last['at'] <= $now;
        $since = $isSame && is_int($last['since'] ?? null) ? $last['since'] : null;
        if (!$isSame || $now - $last['at'] >= self::FRESH_SECONDS) {
            $isNear = $isSame && $now - $last['at'] <= self::GAP_SECONDS;
            $since = $this->nobodyPlays($servers) ? ($isNear ? $since : null) ?? $now : null;
            $this->cache->put(self::KEY, ['servers' => $servers, 'at' => $now, 'since' => $since]);
        }

        return $since !== null && $now - $since >= self::SAVING_SECONDS;
    }

    /**
     * @return array{list<string>, list<string>} the addresses, and what is not one
     */
    public static function read(mixed $setting): array
    {
        $servers = $wrong = [];
        foreach (is_array($setting) ? $setting : [$setting] as $address) {
            $isAddress = is_string($address) && preg_match('/^[A-Za-z0-9.-]{1,253}:(\d{1,5})$/D', $address, $m) === 1 && $m[1] > 0 && $m[1] < 65536;
            $isAddress ? $servers[] = $address : $wrong[] = (string) json_encode($address);
        }

        return [array_values(array_unique($servers)), $wrong];
    }

    /** @param list<string> $servers */
    private function nobodyPlays(array $servers): bool
    {
        $answers = $this->a2s->info($servers);

        return count($answers) === count($servers) && array_sum(array_column($answers, 'players')) === 0;
    }
}
