<?php

declare(strict_types=1);

namespace App\Core\Access;

use App\Core\Db\{Connection, PanelTables};
use App\Core\I18n\Refusal;
use App\Core\Module\Hooks;
use App\Core\Support\{Log, SteamId, Time};
use Throwable;

defined('SP_ROOT') || exit;

/** Roles, their permissions and rules, and who holds them. */
final class Roles
{
    public const string OWNER = 'owner';

    /** @var array<int, Role>|null */
    private ?array $all = null;

    public function __construct(
        private readonly Connection $db,
        private readonly PanelTables $tables,
        private readonly Hooks $hooks,
        private readonly Log $log,
    ) {
    }

    /** @return array<int, Role> by id, highest weight first */
    public function all(): array
    {
        if ($this->all !== null) {
            return $this->all;
        }
        $permissions = $links = [];
        foreach ($this->db->all("SELECT role_id, kind, permission FROM {$this->t('role_permissions')} ORDER BY permission") as $row) {
            $permissions[(int) $row['role_id']][(string) $row['kind']][] = (string) $row['permission'];
        }
        foreach ($this->db->all("SELECT role_id, source, value FROM {$this->t('role_links')} ORDER BY id") as $row) {
            $links[(int) $row['role_id']][] = ['source' => (string) $row['source'], 'value' => (string) $row['value']];
        }
        $this->all = [];
        foreach ($this->db->all("SELECT * FROM {$this->t('roles')} ORDER BY weight DESC, id") as $row) {
            $id = (int) $row['id'];
            $this->all[$id] = new Role(
                $id,
                (string) $row['slug'],
                (string) $row['name'],
                (string) $row['color'],
                (int) $row['weight'],
                (bool) $row['is_system'],
                (string) $row['description'],
                $permissions[$id]['panel'] ?? [],
                $permissions[$id]['game'] ?? [],
                $links[$id] ?? [],
            );
        }

        return $this->all;
    }

    /** @return array<string, RoleSource> every source a rule can use, core's and the modules' */
    public function sources(): array
    {
        $sources = [
            new RoleSource('steamid', 'roles.source.steamid', static fn (string $id): array => [$id]),
            new RoleSource('authenticated', 'roles.source.authenticated', static fn (string $id): array => ['']),
            new RoleSource('anonymous', 'roles.source.anonymous', static fn (string $id): array => []),
        ];
        foreach ($this->hooks->collect('role.sources') as $source) {
            if ($source instanceof RoleSource) {
                $sources[] = $source;
            }
        }

        return array_column($sources, null, 'id');
    }

    /**
     * The roles a visitor holds. A source that cannot be read grants nothing, and the second value is then false:
     * the caller must not keep that answer.
     *
     * @return array{list<int>, bool}
     */
    public function resolve(?string $steamId, ?int $userId): array
    {
        $links = array_merge(...array_map(static fn (Role $r): array => array_column($r->links, 'source'), array_values($this->all())));
        $sources = array_intersect_key($this->sources(), array_flip($links));
        $holds = [];
        $complete = true;
        if ($steamId !== null) {
            foreach ($sources as $id => $source) {
                try {
                    $holds[$id] = array_map(self::fold(...), ($source->valuesOf)($steamId));
                } catch (Throwable $e) {
                    $this->log->error("role source $id", $e);
                    $complete = false;
                }
            }
        }
        $manual = $userId === null ? [] : array_map(intval(...), array_column($this->db->all(
            "SELECT role_id FROM {$this->t('user_roles')} WHERE user_id = :user AND (expires_at IS NULL OR expires_at > :now)",
            ['user' => $userId, 'now' => Time::now()],
        ), 'role_id'));

        $ids = [];
        foreach ($this->all() as $role) {
            $matching = array_filter($role->links, static fn (array $l): bool => $l['source'] === 'anonymous'
                ? $steamId === null
                : in_array(self::fold($l['value']), $holds[$l['source']] ?? [], true));
            if ($matching !== [] || in_array($role->id, $manual, true)) {
                $ids[] = $role->id;
            }
        }

        return [$ids, $complete];
    }

    /**
     * @param list<string> $panel
     * @param list<string> $game
     * @param list<array{source: string, value: string}> $links
     * @return int the role's id
     */
    public function save(?int $id, string $name, string $color, int $weight, array $panel, array $game, array $links): int
    {
        $role = $id === null ? null : ($this->all()[$id] ?? throw new Refusal('roles.gone'));
        $name = trim($name);
        if ($name === '' || mb_strlen($name) > 64) {
            throw new Refusal('roles.no.name');
        }
        if (!preg_match('/^#[0-9a-f]{6}$/Di', $color)) {
            throw new Refusal('roles.no.colour');
        }
        foreach ([...$panel, ...$game] as $permission) {
            if (!Permissions::isValid($permission)) {
                throw new Refusal('roles.no.permission', ['permission' => $permission]);
            }
        }
        $sources = $this->sources();
        foreach ($links as $link) {
            // A rule of a module that is off now is kept, so turning a module off and on loses nothing.
            if (!isset($sources[$link['source']]) && !in_array($link, $role->links ?? [], true)) {
                throw new Refusal('roles.no.rule', ['rule' => $link['source']]);
            }
            if ($link['source'] === 'steamid' && !SteamId::isValid($link['value'])) {
                throw new Refusal('roles.no.steamid', ['value' => $link['value']]);
            }
        }
        if ($role?->slug === self::OWNER) {
            if (!in_array('*', $panel, true)) {
                throw new Refusal('roles.no.star');
            }
            $kinds = array_unique(array_column($links, 'source'));
            if ($kinds === []) {
                throw new Refusal('roles.no.owner');
            }
            if (array_diff($kinds, ['steamid']) !== []) {
                throw new Refusal('roles.no.ownerrule');
            }
        }

        $id = $this->db->transaction(function (Connection $db) use ($id, $role, $name, $color, $weight, $panel, $game, $links): int {
            $row = ['name' => $role?->isSystem ? $role->name : $name, 'color' => strtolower($color), 'weight' => $weight];
            if ($id === null) {
                $db->insert($this->tables->name('roles'), $row + ['slug' => 'role-' . bin2hex(random_bytes(6))]);
                $id = $db->lastInsertId();
            } else {
                $db->execute("UPDATE {$this->t('roles')} SET name = :name, color = :color, weight = :weight WHERE id = :id", $row + ['id' => $id]);
            }
            $this->writeAccess($db, $id, $panel, $game, $links);

            return $id;
        });
        $this->all = null;

        return $id;
    }

    public function delete(int $id): void
    {
        $role = $this->all()[$id] ?? throw new Refusal('roles.gone');
        if ($role->isSystem) {
            throw new Refusal('roles.no.builtin');
        }
        $this->db->transaction(function (Connection $db) use ($id): void {
            foreach (['role_permissions' => 'role_id', 'role_links' => 'role_id', 'user_roles' => 'role_id', 'roles' => 'id'] as $table => $column) {
                $db->execute("DELETE FROM {$this->t($table)} WHERE $column = :id", ['id' => $id]);
            }
        });
        $this->all = null;
    }

    /** The roles of POC §9.2, once, by the installer. */
    public function seed(string $ownerSteamId): void
    {
        if ($this->all() !== []) {
            return;
        }
        $link = static fn (string $source, string $value = ''): array => ['source' => $source, 'value' => $value];
        $roles = [
            [self::OWNER, 'Owner', '#eabe54', 100, true, ['*'], [], [$link('steamid', $ownerSteamId)]],
            ['web-admin', 'Web admin', '#c08cff', 80, false, ['panel.*', 'shop.*'], [], []],
            [
                'server-admin',
                'Server admin',
                '#eb4b4b',
                60,
                false,
                [
                    'admins.bans.*',
                    'admins.comms.*',
                    'admins.ip.view',
                    'admins.sessions.view',
                    'vipcore.manage',
                    'shop.ledger.view',
                    'shop.credits.manage',
                ],
                [],
                [$link('admins.group', 'admin')],
            ],
            [
                'moderator',
                'Moderator',
                '#5aaeff',
                40,
                false,
                ['admins.bans.create', 'admins.bans.lift', 'admins.comms.create', 'admins.comms.lift'],
                [],
                [$link('admins.group', 'moderator')],
            ],
            ['vip', 'VIP', '#f0953a', 20, false, ['weaponskins.use'], ['vip'], [$link('vipcore.group', 'GOLD'), $link('vipcore.group', 'LEGEND')]],
            ['player', 'Player', '#a9b6c4', 1, true, ['public.view', 'weaponskins.use', 'shop.use', 'profile.edit'], [], [$link('authenticated')]],
            ['guest', 'Guest', '#8091a5', 0, true, ['public.view'], [], [$link('anonymous')]],
        ];
        $this->db->transaction(function (Connection $db) use ($roles): void {
            foreach ($roles as [$slug, $name, $color, $weight, $system, $panel, $game, $links]) {
                $db->insert(
                    $this->tables->name('roles'),
                    ['slug' => $slug, 'name' => $name, 'color' => $color, 'weight' => $weight, 'is_system' => (int) $system],
                );
                $this->writeAccess($db, $db->lastInsertId(), $panel, $game, $links);
            }
        });
        $this->all = null;
    }

    /**
     * @param list<string> $panel
     * @param list<string> $game
     * @param list<array{source: string, value: string}> $links
     */
    private function writeAccess(Connection $db, int $id, array $panel, array $game, array $links): void
    {
        $db->execute("DELETE FROM {$this->t('role_permissions')} WHERE role_id = :id", ['id' => $id]);
        $db->execute("DELETE FROM {$this->t('role_links')} WHERE role_id = :id", ['id' => $id]);
        foreach (['panel' => $panel, 'game' => $game] as $kind => $permissions) {
            foreach (array_unique($permissions) as $permission) {
                $db->insert($this->tables->name('role_permissions'), ['role_id' => $id, 'kind' => $kind, 'permission' => $permission]);
            }
        }
        foreach ($links as $link) {
            $db->insert($this->tables->name('role_links'), ['role_id' => $id] + $link);
        }
    }

    /** Admins matches group names whatever their case. */
    private static function fold(string $value): string
    {
        return mb_strtolower(trim($value));
    }

    private function t(string $table): string
    {
        return $this->db->quote($this->tables->name($table));
    }
}
