<?php

declare(strict_types=1);

namespace Modules\Admins;

use App\Core\Support\{Duration, Ip, Time};

defined('SP_ROOT') || exit;

/** One ban, gag, mute or silence, read the way the plugin reads it (POC §8.1). Times are Unix milliseconds. */
final readonly class Punishment
{
    private const int BY_IP = 2;

    /** @param non-empty-list<int> $ids two for a silence, which the plugin stores as a gag and a mute */
    public function __construct(
        public array $ids,
        public string $kind,
        public string $steamId,
        private string $playerName,
        public string $ip,
        private int $type,
        public int $expiresAt,
        public int $length,
        public string $reason,
        public string $adminSteamId,
        public string $adminName,
        public string $server,
        public bool $global,
        public int $createdAt,
        private bool $lifted,
        private int $now,
    ) {
    }

    /** @param array<string, mixed> $row as Punishments selects it */
    public static function fromRow(string $list, array $row, ?int $now = null): self
    {
        $ids = array_values(array_unique([(int) $row['id'], (int) $row['last_id']]));
        $kind = match (true) {
            $list === 'bans' => 'ban',
            (int) $row['first_kind'] !== (int) $row['last_kind'] => 'silence',
            (int) $row['first_kind'] === 1 => 'gag',
            default => 'mute',
        };

        return new self(
            $ids,
            $kind,
            (string) $row['steam_id'],
            (string) $row['player_name'],
            (string) $row['player_ip'],
            (int) $row['type'],
            (int) $row['expires_at'],
            (int) $row['length'],
            (string) $row['reason'],
            (string) $row['admin_steam_id'],
            (string) $row['admin_name'],
            (string) $row['server'],
            (int) $row['is_global'] === 1,
            (int) $row['created_at'],
            (int) $row['lifted'] === 1,
            $now ?? Time::nowMs(),
        );
    }

    public function number(): string
    {
        return '#' . implode('+', $this->ids);
    }

    public function route(): string
    {
        return $this->kind === 'ban' ? 'admins.bans.show' : 'admins.comms.show';
    }

    /** By the clock: the stored Status lags until a server's next sync, and only says how an ended one ended. */
    public function status(): string
    {
        return match (true) {
            $this->expiresAt === 0 || $this->expiresAt > $this->now => 'active',
            $this->lifted => 'lifted',
            default => 'expired',
        };
    }

    public function isPermanent(): bool
    {
        return $this->length === 0;
    }

    /** The text key and the time in it: "4d 3h left", "ended 2d ago", "unbanned 1d ago". */
    public function timeline(): string
    {
        return 'admins.time.' . match ($this->status()) {
            'active' => $this->expiresAt === 0 ? 'forever' : 'left',
            'expired' => 'ended',
            default => "lifted.$this->kind",
        };
    }

    public function timelineSpan(): string
    {
        return Duration::compact(abs($this->expiresAt - $this->now));
    }

    /** Percent served of an active one that will end. */
    public function served(): ?float
    {
        return $this->status() !== 'active' || $this->expiresAt === 0
            ? null
            : max(0, min(100, ($this->now - $this->createdAt) * 100 / max(1, $this->expiresAt - $this->createdAt)));
    }

    public function isByIp(): bool
    {
        return $this->type === self::BY_IP;
    }

    /** An address nobody was known by has no SteamID, and may stand where the name does. */
    public function hasPlayer(): bool
    {
        return $this->steamId !== '0';
    }

    public function name(bool $seesIps = false): string
    {
        return !$seesIps && filter_var($this->playerName, FILTER_VALIDATE_IP) !== false ? Ip::mask($this->playerName) : $this->playerName;
    }
}
