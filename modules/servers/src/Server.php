<?php

declare(strict_types=1);

namespace Modules\Servers;

use App\Core\Module\GameServer;

defined('SP_ROOT') || exit;

/** One game server, as the browser shows it. */
final readonly class Server
{
    /**
     * @param int $lastSeen Unix milliseconds of its last report; 0 is never
     * @param array{map: string, players: int, max: int, bots: int}|null $live from A2S
     * @param int $asOf Unix seconds when $live was received
     * @param list<array{steamId: string, name: string, ip: string, since: int}> $players with an open session, longest first
     * @param string $reported the hostname the server itself reports; $hostname may be the owner's own
     * @param string $mode the owner's tag, such as Retakes
     * @param string $picture of the map, when the owner uploaded one
     */
    public function __construct(
        public string $guid,
        public string $ip,
        public int $port,
        public string $hostname,
        public int $lastSeen,
        public bool $online,
        public ?array $live,
        public int $asOf,
        public array $players,
        public int $sessions,
        public string $reported = '',
        public string $mode = '',
        public string $picture = '',
    ) {
    }

    /** Empty until Steam has given the server its address. */
    public function address(): string
    {
        return $this->ip === '' ? '' : "$this->ip:$this->port";
    }

    /** 'a2s', 'last' when only an older answer is known, or 'sessions'. */
    public function source(): string
    {
        return match (true) {
            $this->live === null => 'sessions',
            time() - $this->asOf > 2 * ServerList::REFRESH_SECONDS => 'last',
            default => 'a2s',
        };
    }

    /** An old answer's count is older than the sessions, which are at most a minute behind. */
    public function count(): int
    {
        return $this->source() === 'a2s' ? $this->live['players'] ?? 0 : $this->sessions;
    }

    public function isFull(): bool
    {
        return $this->online && $this->live !== null && $this->live['max'] > 0 && $this->count() >= $this->live['max'];
    }

    public function forOthers(): GameServer
    {
        return new GameServer(
            $this->guid,
            $this->hostname,
            $this->address(),
            $this->online,
            $this->map() ?: null,
            $this->online ? $this->count() : 0,
            $this->live['max'] ?? null,
        );
    }

    /** Workshop maps report 'workshop/123/awp_lego_2'. */
    public function map(): string
    {
        return basename($this->live['map'] ?? '');
    }

    public function mapTitle(): string
    {
        return strtr((string) preg_replace('/^[a-z]+_/', '', $this->map()), '_', ' ');
    }

    /** The ground drawn where there is no picture of the map. */
    public function mapClass(): string
    {
        return match (true) {
            str_starts_with($this->map(), 'awp_') => 'awp',
            (bool) preg_match('/^(aim|am)_/', $this->map()) => 'aim',
            str_starts_with($this->map(), 'surf_') => 'surf',
            default => '',
        };
    }
}
