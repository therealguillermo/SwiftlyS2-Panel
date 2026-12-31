<?php

declare(strict_types=1);

namespace Tests\Modules;

use App\Core\Access\{GamePermissions, Role, Roles, RoleSource};
use App\Core\Auth\User;
use App\Core\Db\Connection;
use App\Core\Module\{Hooks, ModuleSettings};
use App\Core\Support\{Lock, Log};
use InvalidArgumentException;
use Modules\Admins\{AccessPolicy, AdminAccess, AdminEditor, Punishments};
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Texts;
use Throwable;

final class AdminEditorTest extends PluginTestCase
{
    private const string HEAD = '76561198000000001';
    private const string OTHER = '76561198000000002';
    private const string BOSS = '76561198000000003';
    private const array ENTRY = ['name' => 'New', 'permissions' => [], 'groups' => [], 'servers' => ['awp'], 'immunity' => 0];

    private Connection $db;

    /** A server each named awp and dm; Head has immunity 50, admins.commands.* and the group mod, Boss immunity 90. */
    private function seed(string $uri): ModuleSettings
    {
        $settings = $this->pluginModule($uri, 'admins', 'admins', 'admins');
        $this->db = $settings->connection('admins');
        foreach (['awp', 'dm'] as $guid) {
            $this->db->insert('servers', ['IP' => '', 'Port' => 0, 'Hostname' => $guid, 'GUID' => $guid, 'LastSeenAt' => 0]);
        }
        foreach ([['mod', '["admins.commands.gag"]', 40], ['root', '["admins.*"]', 40], ['chief', '[]', 90], ['linked', '[]', 10]] as [$name, $permissions, $immunity]) {
            $this->db->insert('groups', ['Name' => $name, 'Permissions' => $permissions, 'Servers' => '["awp","dm"]', 'Immunity' => $immunity]);
        }
        foreach ([[self::HEAD, 'Head', '["admins.commands.*"]', 50], [self::BOSS, 'Boss', '["admins.*"]', 90]] as [$id, $name, $permissions, $immunity]) {
            $this->db->insert(
                'admins',
                [
                    'SteamId64' => (int) $id,
                    'Username' => $name,
                    'Permissions' => $permissions,
                    'Groups' => '["Mod"]',
                    'Immunity' => $immunity,
                    'Servers' => '["AWP"]',
                ],
            );
        }

        return $settings;
    }

    private function editor(ModuleSettings $settings): AdminEditor
    {
        $hooks = new Hooks(static fn (string $module, string $hook, Throwable $e) => throw $e);
        $access = new AdminAccess($settings);
        $hooks->on('game.permissions', $access->permissions(...));
        $hooks->on('role.sources', static fn () => new RoleSource('admins.group', 'x', $access->groupNames(...)));
        $roles = new Roles($this->panel, $this->tables(), $hooks, new Log(sys_get_temp_dir()));
        if ($roles->all() === []) {
            $roles->save(null, 'Senior', '#ffffff', 80, [], [], [['source' => 'admins.group', 'value' => 'Linked']]);
        }

        return new AdminEditor($settings, $access, new Punishments($settings), new AccessPolicy($access, $roles, new GamePermissions($hooks)), new Lock(sys_get_temp_dir()));
    }

    /** @param list<string> $panel */
    private static function user(string $steamId, array $panel, int $weight = 60): User
    {
        return new User(1, $steamId, 'web', null, [new Role(99, 'x', 'x', '#ffffff', $weight, false, '', $panel, [], [])]);
    }

    /** @param callable(): mixed $work */
    private static function refused(string $why, callable $work): void
    {
        try {
            $work();
        } catch (InvalidArgumentException $e) {
            self::assertStringContainsString($why, Texts::of($e));

            return;
        }
        self::fail("Not refused: $why");
    }

    #[DataProvider('databases')]
    public function testEntriesAreWrittenAsThePluginReadsThem(string $uri): void
    {
        $settings = $this->seed($uri);
        $owner = self::user(self::HEAD, ['*']);
        $entry = ['name' => ' Žinia ', 'permissions' => ['vip', 'admins.*'], 'groups' => ['Mod'], 'servers' => ['awp', 'dm'], 'immunity' => 100];
        self::assertSame(self::OTHER, $this->editor($settings)->saveAdmin($owner, null, 'STEAM_0:0:19867137', $entry));
        $row = $this->db->one("SELECT * FROM {$this->db->quote('admins')} WHERE {$this->db->quote('SteamId64')} = " . self::OTHER) ?? [];
        unset($row['Id']);
        self::assertEquals(
            [
                'SteamId64' => self::OTHER,
                'Username' => 'Žinia',
                'Permissions' => '["vip","admins.*"]',
                'Groups' => '["Mod"]',
                'Immunity' => 100,
                'Servers' => '["awp","dm"]',
            ],
            $row,
        );

        $editor = $this->editor($settings);
        self::refused('is an admin already', static fn () => $editor->saveAdmin($owner, null, self::OTHER, $entry));
        self::refused('Another admin is called', static fn () => $editor->saveAdmin($owner, self::OTHER, '', ['name' => 'boss'] + $entry));
        $refuse = static fn (string $why, array $change) => self::refused($why, static fn () => $editor->saveAdmin($owner, null, '76561198000000009', $change + self::ENTRY)); // @phpstan-ignore argument.type
        $refuse('without emoji', ['name' => 'Ace 🎯']);
        $refuse('not a permission', ['permissions' => ['admins..ban']]);
        $refuse('There is no group nope', ['groups' => ['nope']]);
        $refuse('no such server', ['servers' => ['gone']]);
        $refuse('at least one server', ['servers' => []]);
        $refuse('Immunity is a number', ['immunity' => -1]);

        $editor->saveAdmin($owner, self::OTHER, '', ['name' => 'Renamed', 'groups' => []] + $entry);
        $editor->deleteAdmin($owner, self::BOSS);
        $editor->saveGroup($owner, 'MOD', ['name' => 'ignored', 'permissions' => ['vip']] + self::ENTRY);
        $editor->saveGroup($owner, null, ['name' => 'Fresh'] + self::ENTRY);
        self::refused('such a group already', static fn () => $editor->saveGroup($owner, null, ['name' => 'ROOT'] + self::ENTRY));
        $editor->deleteGroup($owner, 'root');
        $access = new AdminAccess($settings);
        self::assertEqualsCanonicalizing(['Head', 'Renamed'], array_column($access->admins(), 'name'));
        self::assertEqualsCanonicalizing(['mod', 'chief', 'linked', 'fresh'], array_keys($access->groups()));
        self::assertSame(['vip'], $access->groups()['mod']['permissions']);

        $editor->exclude($owner, self::OTHER, 'Žinia');
        self::assertSame(
            [[self::OTHER, 'Žinia', 'Head']],
            array_map(static fn (array $x): array => [$x['steamId'], $x['name'], $x['admin']], $access->exclusions()),
        );
        self::refused('excluded already', static fn () => $editor->exclude($owner, self::OTHER, ''));
        $editor->removeExclusion(self::OTHER);
        self::assertSame([], $access->exclusions());
    }

    /** Each editor stands for a request that has read the tables already. */
    #[DataProvider('databases')]
    public function testTwoPeopleSavingAtOnceMakeOneEntry(string $uri): void
    {
        $settings = $this->seed($uri);
        $owner = self::user(self::HEAD, ['*']);
        [$one, $other] = [$this->editor($settings), $this->editor($settings)];
        foreach ([$one, $other] as $editor) {
            self::refused('such a group already', static fn () => $editor->saveGroup($owner, null, ['name' => 'root'] + self::ENTRY));
        }
        $one->saveGroup($owner, null, ['name' => 'Fresh'] + self::ENTRY);
        self::refused('such a group already', static fn () => $other->saveGroup($owner, null, ['name' => 'fresh'] + self::ENTRY));
        $one->saveAdmin($owner, null, self::OTHER, self::ENTRY);
        self::refused('is an admin already', static fn () => $other->saveAdmin($owner, null, self::OTHER, self::ENTRY));
        $one->exclude($owner, self::OTHER, 'x');
        self::refused('excluded already', static fn () => $other->exclude($owner, self::OTHER, 'x'));
        $access = new AdminAccess($settings);
        self::assertSame([5, 3, 1], [count($this->db->all("SELECT * FROM {$this->db->quote('groups')}")), count($access->admins()), count($access->exclusions())]);
    }

    #[DataProvider('databases')]
    public function testNobodyGivesMoreThanTheyHave(string $uri): void
    {
        $settings = $this->seed($uri);
        $editor = $this->editor($settings);
        $head = self::user(self::HEAD, ['admins.admins.manage']);
        $new = static fn (array $change) => $editor->saveAdmin($head, null, self::OTHER, $change + self::ENTRY); // @phpstan-ignore argument.type
        self::refused('more immunity than your own 50', static fn () => $new(['immunity' => 51]));
        self::refused('do not have: admins.*', static fn () => $new(['permissions' => ['admins.*']]));
        self::refused('do not have: admins.*', static fn () => $new(['groups' => ['Root']]));
        self::refused('group chief has more immunity', static fn () => $new(['groups' => ['chief']]));
        self::refused('website role Senior', static fn () => $new(['groups' => ['LINKED']]));
        self::refused('too high', static fn () => $editor->saveAdmin($head, self::BOSS, '', self::ENTRY));
        self::refused('too high', static fn () => $editor->deleteAdmin($head, self::BOSS));
        self::refused('too high', static fn () => $editor->deleteGroup($head, 'chief'));
        self::refused('do not have: admins.*', static fn () => $editor->saveGroup($head, 'mod', ['permissions' => ['admins.*']] + self::ENTRY));
        self::refused('do not have: vip', static fn () => $editor->saveAdmin($head, self::HEAD, '', ['permissions' => ['vip']] + self::ENTRY));
        $new(['immunity' => 50, 'permissions' => ['admins.commands.ban'], 'groups' => ['mod']]);

        // What a lower admin already holds may stay, but not be carried to another server.
        $this->db->insert(
            'admins',
            [
                'SteamId64' => 76561198000000009,
                'Username' => 'Low',
                'Permissions' => '["vip"]',
                'Groups' => '[]',
                'Immunity' => 0,
                'Servers' => '["awp"]',
            ],
        );
        $editor = $this->editor($settings);
        $editor->saveAdmin($head, '76561198000000009', '', ['name' => 'Low', 'permissions' => ['vip'], 'immunity' => 7] + self::ENTRY);
        self::refused(
            'do not have: vip',
            fn () => $this->editor($settings)->saveAdmin(
                $head,
                '76561198000000009',
                '',
                ['name' => 'Low', 'permissions' => ['vip'], 'servers' => ['awp', 'dm']] + self::ENTRY,
            ),
        );
    }
}
