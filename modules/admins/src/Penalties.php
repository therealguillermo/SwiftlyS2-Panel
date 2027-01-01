<?php

declare(strict_types=1);

namespace Modules\Admins;

use App\Core\Db\Connection;
use App\Core\I18n\Refusal;
use App\Core\Module\ModuleSettings;
use App\Core\Support\{Ip, Lock, SteamId, Time};
use InvalidArgumentException;

defined('SP_ROOT') || exit;

/**
 * Gives, lifts and changes punishments with exactly the rows the plugin writes (POC §8.1). Nothing is ever deleted.
 * Servers pick a change up with their next sync, half a minute later by default.
 */
final readonly class Penalties
{
    private const int BY_STEAMID = 1;
    private const int BY_IP = 2;

    /** Two people giving the same length at once do not end at the same millisecond. */
    private const int SAME_END_MS = 60_000;

    /** SanctionKind; a silence is both. */
    private const array SANCTIONS = ['gag' => [1], 'mute' => [2], 'silence' => [1, 2]];

    public function __construct(
        private ModuleSettings $settings,
        private AdminAccess $access,
        private Sessions $sessions,
        private Punishments $punishments,
        private Lock $lock,
    )
    {
    }

    /**
     * @param string $kind ban, gag, mute or silence
     * @param string $target a SteamID in any form, or an IP address, which then holds everyone on it
     * @param int $length milliseconds; 0 is permanent
     * @param ?string $server the GUID it applies on; null for every server
     * @param array{id: string, name: string} $issuer
     * @param bool $isAbove whoever holds *, whom immunity does not stop, as it does not stop the server console
     * @return Punishment as it was stored
     * @throws InvalidArgumentException with the reason it is refused
     */
    public function give(string $kind, string $target, int $length, string $reason, ?string $server, array $issuer, bool $isAbove): Punishment
    {
        $reason = trim($reason);
        if ($reason === '' || mb_strlen($reason) > 255) {
            throw new Refusal('admins.no.reason');
        }
        $text = new TextColumns($this->db());
        if (!$text->canHold($reason)) {
            throw new Refusal('admins.no.emoji');
        }
        if ($server !== null && !isset($this->punishments->servers()[$server])) {
            throw new Refusal('admins.no.where');
        }
        [$steamId, $name, $ip, $type] = $this->subject($kind, $target, $server, $isAbove ? null : $issuer['id']);
        $now = Time::nowMs();
        $row = [
            'SteamId64' => (int) $steamId,
            'PlayerName' => $text->name($name, 255),
            'PlayerIp' => $ip,
            'ExpiresAt' => $length === 0 ? 0 : $now + $length,
            'Length' => $length,
            'Reason' => $reason,
            'AdminSteamId64' => (int) $issuer['id'],
            'AdminName' => $text->name($this->access->admins()[$issuer['id']]['name'] ?? $issuer['name'], 255),
            'Server' => $server ?? $this->home(),
            'CreatedAt' => $now,
            'UpdatedAt' => $now,
            'Status' => 0,
        ];
        $list = $kind === 'ban' ? 'bans' : 'comms';
        $store = fn (): int => $this->db()->transaction(static function (Connection $db) use ($kind, $row, $type, $server): int {
            if ($kind === 'ban') {
                $db->insert('bans', $row + ['BanType' => $type, 'GlobalBan' => $server === null]);
            } else {
                foreach (self::SANCTIONS[$kind] ?? throw new Refusal('admins.no.punishment') as $sanction) {
                    $db->insert('sanctions', $row + ['SanctionType' => $type, 'SanctionKind' => $sanction, 'GlobalSanction' => $server === null]);
                }
            }

            return $db->lastInsertId();
        });
        // Two people punishing at once take turns: each punishment would have to be lifted by itself.
        $id = $this->lock->run($list, function () use ($kind, $list, $row, $type, $server, $store): int {
            $until = $row['ExpiresAt'] === 0 ? 0 : $row['ExpiresAt'] - self::SAME_END_MS;
            $target = $type === self::BY_IP ? $row['PlayerIp'] : $row['SteamId64'];
            $numbers = [];
            foreach (self::SANCTIONS[$kind] ?? [null] as $sanction) {
                $active = $this->punishments->active($list, $sanction, $type, $target, $server, $until);
                if ($active === null) {
                    return $store(); // A silence still adds the half that is missing.
                }
                $numbers[] = $active->number();
            }
            throw new Refusal($kind === 'ban' ? 'admins.no.banned' : 'admins.no.silenced', ['number' => implode(', ', array_unique($numbers))]);
        });

        return $this->punishments->find($list, $id) ?? throw new Refusal('admins.no.readback');
    }

    /** Ends it now and marks it lifted. False when it had ended by itself or by someone else. */
    public function lift(Punishment $p): bool
    {
        $now = Time::nowMs();

        return $this->change($p, ['ExpiresAt' => $now, 'UpdatedAt' => $now, 'Status' => 1], $now);
    }

    /** The new length counts from now, as in the game. */
    public function changeLength(Punishment $p, int $length): bool
    {
        $now = Time::nowMs();

        return $this->change($p, ['Length' => $length, 'ExpiresAt' => $length === 0 ? 0 : $now + $length, 'UpdatedAt' => $now], $now);
    }

    /** @param array<string, int> $values */
    private function change(Punishment $p, array $values, int $now): bool
    {
        return $this->db()->transaction(static function (Connection $db) use ($p, $values, $now): bool {
            $q = $db->quote(...);
            $set = implode(', ', array_map(static fn (string $c): string => "{$q($c)} = :$c", array_keys($values)));
            $changed = 0;
            foreach ($p->ids as $id) {
                $changed += $db->execute(
                    "UPDATE {$q($p->kind === 'ban' ? 'bans' : 'sanctions')} SET $set WHERE {$q('Id')} = :id AND ({$q('ExpiresAt')} = 0 OR {$q('ExpiresAt')} > :now)",
                    $values + ['id' => $id, 'now' => $now],
                );
            }

            return $changed > 0;
        });
    }

    /**
     * Who is meant, as the plugin's ban and gag commands work it out: a SteamID with the address its player is
     * connected from, or an address with the one player on it.
     *
     * @param ?string $issuer whose immunity counts; null when nothing stops them
     * @return array{string, string, string, int} SteamID or '0', name, address or '', type
     */
    private function subject(string $kind, string $target, ?string $server, ?string $issuer): array
    {
        $ip = Ip::parse($target);
        if ($ip === null) {
            $steamId = SteamId::parse($target) ?? throw new Refusal('admins.no.target');
            $this->mustReach($issuer, $steamId, $server);

            return [$steamId, $this->sessions->names([$steamId])[$steamId] ?? 'Unknown', $this->sessions->address($steamId), self::BY_STEAMID];
        }
        // Everyone connected from the address is held, but for those an IP ban lets in.
        $players = $this->sessions->onAddress($ip);
        if ($kind === 'ban') {
            $players = array_diff_key($players, array_flip(array_column($this->access->exclusions(), 'steamId')));
        }
        foreach (array_keys($players) as $steamId) {
            $this->mustReach($issuer, (string) $steamId, $server);
        }

        return count($players) === 1 ? [(string) array_key_first($players), reset($players), $ip, self::BY_IP] : ['0', 'Unknown', $ip, self::BY_IP];
    }

    private function mustReach(?string $issuer, string $steamId, ?string $server): void
    {
        if ($issuer !== null && !$this->access->canTarget($issuer, $steamId, $server)) {
            throw new Refusal('admins.no.reach', ['name' => $this->access->admins()[$steamId]['name'] ?? $steamId]);
        }
    }

    /** The plugin notes which server a global one came from; the website has none, so it borrows one. */
    private function home(): string
    {
        $home = $this->settings->string('homeServer');

        return $home !== '' ? $home : (string) array_key_first($this->punishments->servers());
    }

    private function db(): Connection
    {
        return $this->settings->connection('admins');
    }
}
