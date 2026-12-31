<?php

declare(strict_types=1);

namespace Modules\Admins;

use App\Core\Module\ModuleSettings;
use UnexpectedValueException;

defined('SP_ROOT') || exit;

/**
 * Admins and groups, with the plugin's rules: an entry applies on the servers whose GUID it lists and there is no
 * wildcard, a group adds to its members only where both apply, and names and GUIDs match regardless of case.
 */
final class AdminAccess
{
    /** @var array<string, array{name: string, permissions: list<string>, servers: list<string>, immunity: int}>|null by folded name */
    private ?array $groups = null;

    /** @var array<array-key, array{name: string, permissions: list<string>, groups: list<string>, servers: list<string>, immunity: int}>|null by SteamID */
    private ?array $admins = null;

    public function __construct(private readonly ModuleSettings $settings)
    {
    }

    /** The next question reads the tables again. */
    public function forget(): void
    {
        $this->groups = null;
        $this->admins = null;
    }

    /** @return array<string, array{name: string, permissions: list<string>, servers: list<string>, immunity: int}> */
    public function groups(): array
    {
        if ($this->groups === null) {
            $this->groups = [];
            foreach ($this->rows('groups', 'Name') as $r) {
                $this->groups[self::fold((string) $r['Name'])] = [
                    'name' => (string) $r['Name'],
                    'permissions' => self::list($r['Permissions']),
                    'servers' => self::list($r['Servers']),
                    'immunity' => (int) $r['Immunity'],
                ];
            }
        }

        return $this->groups;
    }

    /** @return array<array-key, array{name: string, permissions: list<string>, groups: list<string>, servers: list<string>, immunity: int}> */
    public function admins(): array
    {
        if ($this->admins === null) {
            $this->admins = [];
            foreach ($this->rows('admins', 'Username') as $r) {
                $this->admins[(string) $r['SteamId64']] = [
                    'name' => (string) $r['Username'],
                    'permissions' => self::list($r['Permissions']),
                    'groups' => self::list($r['Groups']),
                    'servers' => self::list($r['Servers']),
                    'immunity' => (int) $r['Immunity'],
                ];
            }
        }

        return $this->admins;
    }

    /** An admin somewhere, whichever server the website goes by, or on one server. */
    public function isAdmin(string $steamId, ?string $server = null): bool
    {
        $servers = $this->admins()[$steamId]['servers'] ?? [];

        return $server === null ? $servers !== [] : in_array(self::fold($server), array_map(self::fold(...), $servers), true);
    }

    /** @return list<string> the groups that add something to this admin on the servers that count here */
    public function groupNames(string $steamId): array
    {
        return array_column($this->applying($steamId, $this->scope($steamId)), 'name');
    }

    /** @return list<string> in-game permissions: the admin's own and their groups' */
    public function permissions(string $steamId): array
    {
        $scope = $this->scope($steamId);
        if ($scope === []) {
            return [];
        }

        return array_values(array_unique(array_merge(
            $this->admins()[$steamId]['permissions'],
            ...array_column($this->applying($steamId, $scope), 'permissions'),
        )));
    }

    /** The highest they reach on any of their servers, or what they have on one. Whoever is no admin there has none. */
    public function immunity(string $steamId, ?string $server = null): int
    {
        $admin = $this->isAdmin($steamId, $server) ? $this->admins()[$steamId] : null;
        if ($admin === null) {
            return 0;
        }
        $scope = array_map(self::fold(...), $server === null ? $admin['servers'] : [$server]);

        return max([$admin['immunity'], ...array_column($this->applying($steamId, $scope), 'immunity')]);
    }

    /**
     * The plugin's CanTarget, with its ImmunityMode mirrored in the settings: everyone may act on themselves and on
     * whoever is no admin there.
     *
     * @param ?string $server a GUID; null for all of them, where each side's highest immunity counts
     */
    public function canTarget(string $admin, string $target, ?string $server): bool
    {
        return $admin === $target || !$this->isAdmin($target, $server) || $this->outranks(
            $this->immunity($admin, $server),
            $this->immunity($target, $server),
        );
    }

    /** By ImmunityMode; one the plugin does not know lets nobody through, as there. */
    public function outranks(int $own, int $other): bool
    {
        return match ($this->settings->int('immunityMode')) {
            0 => true,
            1 => $own >= $other,
            2 => $own > $other,
            3 => $own > $other || ($own === 0 && $other === 0),
            default => false,
        };
    }

    /** @return list<array{steamId: string, name: string, admin: string, createdAt: int}> */
    public function exclusions(): array
    {
        return array_map(static fn (array $r): array => [
            'steamId' => (string) $r['SteamId64'],
            'name' => (string) $r['PlayerName'],
            'admin' => (string) $r['AdminName'],
            'createdAt' => (int) $r['CreatedAt'],
        ], $this->rows('ip_ban_exclusions', 'CreatedAt'));
    }

    /**
     * @param list<string> $scope folded GUIDs
     * @return list<array{name: string, permissions: list<string>, servers: list<string>, immunity: int}>
     */
    private function applying(string $steamId, array $scope): array
    {
        $out = [];
        foreach (array_unique(array_map(self::fold(...), $this->admins()[$steamId]['groups'] ?? [])) as $name) {
            $group = $this->groups()[$name] ?? null;
            if ($group !== null && array_intersect(array_map(self::fold(...), $group['servers']), $scope) !== []) {
                $out[] = $group;
            }
        }

        return $out;
    }

    /** @return list<string> the admin's servers that count on the website, folded */
    private function scope(string $steamId): array
    {
        $servers = array_map(self::fold(...), $this->admins()[$steamId]['servers'] ?? []);
        $only = self::fold($this->settings->string('gameServer'));

        return $only === '' ? $servers : array_values(array_intersect($servers, [$only]));
    }

    /** @return list<array<string, mixed>> */
    private function rows(string $table, string $order): array
    {
        $db = $this->settings->connection('admins');

        return $db->all("SELECT * FROM {$db->quote($table)} ORDER BY {$db->quote($order)}");
    }

    /**
     * The plugin's JSON string lists. A damaged one is an error: taken as empty, someone's roles would change.
     *
     * @return list<string>
     */
    private static function list(mixed $json): array
    {
        $list = json_decode((string) $json, true);
        if (!is_array($list)) {
            throw new UnexpectedValueException('A list in the Admins tables is not JSON.');
        }

        return array_values(array_filter(
            array_map(static fn (mixed $v): string => is_string($v) ? trim($v) : '', $list),
            static fn (string $v): bool => $v !== '',
        ));
    }

    public static function fold(string $value): string
    {
        return mb_strtolower(trim($value));
    }
}
