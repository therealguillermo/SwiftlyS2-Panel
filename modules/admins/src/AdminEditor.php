<?php

declare(strict_types=1);

namespace Modules\Admins;

use App\Core\Access\Permissions;
use App\Core\Auth\User;
use App\Core\Db\{Connection, DbException};
use App\Core\I18n\Refusal;
use App\Core\Module\ModuleSettings;
use App\Core\Support\{Lock, SteamId, Time};
use Closure;
use InvalidArgumentException;

defined('SP_ROOT') || exit;

/**
 * Writes admins, groups and IP ban exclusions (POC §8.1). Servers read admins and groups again every minute by
 * default, or at !reloadadmins.
 *
 * @phpstan-type Entry array{name: string, permissions: list<string>, groups: list<string>, servers: list<string>, immunity: int}
 */
final readonly class AdminEditor
{
    /** The width of the plugin's list columns. */
    private const int LIST_BYTES = 16384;

    public function __construct(
        private ModuleSettings $settings,
        private AdminAccess $access,
        private Punishments $punishments,
        private AccessPolicy $policy,
        private Lock $lock,
    )
    {
    }

    /**
     * @param ?string $steamId an existing admin's; null for a new one
     * @param Entry $entry
     * @return string the admin's SteamID
     * @throws InvalidArgumentException with the reason it is refused
     */
    public function saveAdmin(User $user, ?string $steamId, string $newId, array $entry): string
    {
        return $this->alone(fn (): string => $this->storeAdmin($user, $steamId, $newId, $entry));
    }

    /** @param Entry $entry */
    private function storeAdmin(User $user, ?string $steamId, string $newId, array $entry): string
    {
        $before = $steamId === null ? null : ($this->access->admins()[$steamId] ?? throw new Refusal('admins.no.admin'));
        $id = $steamId ?? SteamId::parse($newId) ?? throw new Refusal('error.notsteam');
        if ($before === null && isset($this->access->admins()[$id])) {
            throw new Refusal('admins.no.twice', ['name' => $this->access->admins()[$id]['name']]);
        }
        $entry = $this->checked($entry, $before, 255);
        foreach ($this->access->admins() as $other => $admin) {
            if ((string) $other !== $id && AdminAccess::fold($admin['name']) === AdminAccess::fold($entry['name'])) {
                throw new Refusal('admins.no.samename', ['name' => $admin['name']]);
            }
        }
        $this->mayEdit($user, $id, 0);
        $this->mustPass($user, $before, $entry);
        $row = [
            'Username' => $entry['name'],
            'Permissions' => self::json($entry['permissions']),
            'Groups' => self::json($entry['groups']),
            'Immunity' => $entry['immunity'],
            'Servers' => self::json($entry['servers']),
        ];
        $before === null ? $this->insert('admins', ['SteamId64' => (int) $id] + $row, new Refusal('admins.no.twice', ['name' => $entry['name']])) : $this->update('admins', $row, 'SteamId64', (int) $id);

        return $id;
    }

    public function deleteAdmin(User $user, string $steamId): void
    {
        $this->mayEdit($user, $steamId, 0);
        $this->delete('admins', 'SteamId64', (int) $steamId);
    }

    /**
     * Members carry the group's name, so an existing group keeps its own.
     *
     * @param ?string $name an existing group's; null for a new one
     * @param Entry $entry
     * @throws InvalidArgumentException with the reason it is refused
     */
    public function saveGroup(User $user, ?string $name, array $entry): string
    {
        return $this->alone(fn (): string => $this->storeGroup($user, $name, $entry));
    }

    /** @param Entry $entry */
    private function storeGroup(User $user, ?string $name, array $entry): string
    {
        $before = $name === null ? null : ($this->access->groups()[AdminAccess::fold($name)] ?? throw new Refusal('admins.no.groupgone')) + ['groups' => []];
        $entry = $this->checked(['name' => $before['name'] ?? $entry['name'], 'groups' => []] + $entry, $before, 100);
        if ($before === null && isset($this->access->groups()[AdminAccess::fold($entry['name'])])) {
            throw new Refusal('admins.no.grouptwice');
        }
        $this->mayEdit($user, null, $before['immunity'] ?? 0);
        // Its name can be the rule of a website role, so making it anew counts as giving it.
        $this->mustPass($user, $before, $before === null ? ['groups' => [$entry['name']]] + $entry : $entry);
        $row = ['Permissions' => self::json($entry['permissions']), 'Servers' => self::json($entry['servers']), 'Immunity' => $entry['immunity']];
        $before === null ? $this->insert('groups', ['Name' => $entry['name']] + $row, new Refusal('admins.no.grouptwice')) : $this->update('groups', $row, 'Name', $before['name']);

        return $entry['name'];
    }

    public function deleteGroup(User $user, string $name): void
    {
        $group = $this->access->groups()[AdminAccess::fold($name)] ?? throw new Refusal('admins.no.groupgone');
        $this->mayEdit($user, null, $group['immunity']);
        $this->delete('groups', 'Name', $group['name']);
    }

    /** From now on only bans on this SteamID itself hold the player. */
    public function exclude(User $user, string $steamId, string $name): void
    {
        $this->alone(fn () => $this->storeExclusion($user, $steamId, $name));
    }

    private function storeExclusion(User $user, string $steamId, string $name): void
    {
        if (in_array($steamId, array_column($this->access->exclusions(), 'steamId'), true)) {
            throw new Refusal('admins.no.excluded');
        }
        $text = new TextColumns($this->db());
        $this->insert('ip_ban_exclusions', [
            'SteamId64' => (int) $steamId,
            'PlayerName' => $text->name($name, 128),
            'AdminSteamId64' => (int) $user->steamId,
            'AdminName' => $text->name($this->access->admins()[$user->steamId ?? '']['name'] ?? $user->name, 128),
            'CreatedAt' => Time::nowMs(),
        ], new Refusal('admins.no.excluded'));
    }

    public function removeExclusion(string $steamId): void
    {
        $this->delete('ip_ban_exclusions', 'SteamId64', (int) $steamId);
    }

    /**
     * @param Entry $entry
     * @param array{permissions: list<string>, servers: list<string>, groups: list<string>, ...}|null $before
     * @return Entry
     */
    private function checked(array $entry, ?array $before, int $nameLength): array
    {
        $entry['name'] = trim($entry['name']);
        // The two name columns are utf8mb3 in MySQL and MariaDB, which refuse emoji.
        if ($entry['name'] === '' || mb_strlen($entry['name']) > $nameLength || preg_match('/[\x{10000}-\x{10FFFF}\p{Cc}]/u', $entry['name']) !== 0) {
            throw new Refusal('admins.no.name', ['length' => $nameLength]);
        }
        if ($entry['immunity'] < 0 || $entry['immunity'] > 0x7FFFFFFF) {
            throw new Refusal('admins.no.immunity');
        }
        $folded = static fn (array $list): array => array_map(AdminAccess::fold(...), $list);
        foreach (array_diff($entry['permissions'], $before['permissions'] ?? []) as $permission) {
            Permissions::isValid($permission) || throw new Refusal('roles.no.permission', ['permission' => $permission]);
        }
        foreach (array_diff($folded($entry['groups']), $folded($before['groups'] ?? [])) as $group) {
            isset($this->access->groups()[$group]) || throw new Refusal('admins.no.unknowngroup', ['name' => $group]);
        }
        if (array_diff($folded($entry['servers']), $folded($before['servers'] ?? []), $folded(array_keys($this->punishments->servers()))) !== []) {
            throw new Refusal('servers.gone');
        }
        if ($entry['servers'] === []) {
            throw new Refusal('admins.no.servers');
        }
        foreach (['permissions', 'groups', 'servers'] as $list) {
            strlen(self::json($entry[$list])) <= self::LIST_BYTES || throw new Refusal("admins.no.many.$list");
        }

        return $entry;
    }

    private function mayEdit(User $user, ?string $target, int $immunity): void
    {
        $this->policy->canEdit($user, $target, $immunity) || throw new Refusal('admins.no.above');
    }

    /**
     * @param Entry|null $before
     * @param Entry $after
     */
    private function mustPass(User $user, ?array $before, array $after): void
    {
        $refused = $this->policy->refusal($user, $before, $after);
        $refused === null || throw new Refusal($refused);
    }

    /**
     * Two people saving at once take turns, each with what is stored by then: the plugin's groups have no unique key.
     *
     * @template T
     * @param Closure(): T $work
     * @return T
     */
    private function alone(Closure $work): mixed
    {
        return $this->lock->run('admins', function () use ($work): mixed {
            $this->access->forget();
            try {
                return $work();
            } finally {
                $this->access->forget();
            }
        });
    }

    /**
     * @param array<string, scalar> $row
     * @param Refusal $twice when the game added the same one this very moment
     */
    private function insert(string $table, array $row, Refusal $twice): void
    {
        try {
            $this->db()->insert($table, $row);
        } catch (DbException $e) {
            throw $e->isDuplicate() ? $twice : $e;
        }
    }

    /** @param array<string, scalar> $row */
    private function update(string $table, array $row, string $key, int|string $value): void
    {
        $q = $this->db()->quote(...);
        $set = implode(', ', array_map(static fn (string $c): string => "{$q($c)} = :$c", array_keys($row)));
        $this->db()->execute("UPDATE {$q($table)} SET $set WHERE {$q($key)} = :key", $row + ['key' => $value]);
    }

    private function delete(string $table, string $key, int|string $value): void
    {
        $q = $this->db()->quote(...);
        $this->db()->execute("DELETE FROM {$q($table)} WHERE {$q($key)} = :key", ['key' => $value]);
    }

    /** @param list<string> $list */
    private static function json(array $list): string
    {
        return json_encode($list, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    private function db(): Connection
    {
        return $this->settings->connection('admins');
    }
}
