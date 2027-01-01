<?php

declare(strict_types=1);

namespace Tests\Modules;

use App\Core\Db\{Connection, Dialect};
use App\Core\Module\ModuleSettings;
use App\Core\Support\{Lock, Time};
use InvalidArgumentException;
use Modules\Admins\{AdminAccess, Penalties, Punishment, Punishments, Sessions};
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Texts;

final class AdminsTest extends PluginTestCase
{
    private const string PLAYER = '76561198000000001';
    private const string OTHER = '76561198000000002';
    private const array ALL = ['status' => '', 'kind' => '', 'scope' => '', 'q' => ''];

    /** @param array<string, mixed> $change */
    private function punish(Connection $db, string $table, array $change = []): void
    {
        $now = Time::nowMs();
        $db->insert($table, $change + ['SteamId64' => (int) self::PLAYER, 'PlayerName' => 'π 100% <b>', 'PlayerIp' => '88.106.12.9', 'ExpiresAt' => 0, 'Length' => 0, 'Reason' => 'Cheating', 'AdminSteamId64' => 0, 'AdminName' => 'Console', 'Server' => 'awp', 'CreatedAt' => $now - 60_000, 'UpdatedAt' => $now, 'Status' => 0]
            + ($table === 'bans' ? ['BanType' => 1, 'GlobalBan' => false] : ['SanctionType' => 1, 'SanctionKind' => 1, 'GlobalSanction' => false]));
    }

    public function testStatusFollowsTheClockAndOnlyThenTheStoredOne(): void
    {
        $now = 1_800_000_000_000;
        $row = [
            'id' => 5,
            'last_id' => 5,
            'first_kind' => 0,
            'last_kind' => 0,
            'steam_id' => self::PLAYER,
            'player_name' => '88.106.12.9',
            'player_ip' => '',
            'type' => 1,
            'reason' => '',
            'admin_steam_id' => '0',
            'admin_name' => '',
            'server' => '',
            'is_global' => 0,
            'length' => 86_400_000,
            'created_at' => $now - 43_200_000,
        ];
        foreach ([
            [0, 0, 'active', 'admins.time.forever', '20833d 8h'],
            [$now + 356_400_000, 0, 'active', 'admins.time.left', '4d 3h'],
            [$now + 1000, 1, 'active', 'admins.time.left', '1s'], // a lift ends it; what has not ended holds, whatever Status says
            [$now - 172_800_000, 0, 'expired', 'admins.time.ended', '2d'], // the sync that writes Expired has not run yet
            [$now - 86_400_000, 1, 'lifted', 'admins.time.lifted.ban', '1d'],
        ] as [$expires, $lifted, $status, $timeline, $span]) {
            $p = Punishment::fromRow('bans', $row + ['expires_at' => $expires, 'lifted' => $lifted], $now);
            self::assertSame([$status, $timeline, $span], [$p->status(), $p->timeline(), $p->timelineSpan()]);
        }
        $half = Punishment::fromRow('bans', $row + ['expires_at' => $now + 43_200_000, 'lifted' => 0], $now);
        self::assertEqualsWithDelta(50, $half->served(), 0.01);
        self::assertSame(['88.106.x.x', '88.106.12.9'], [$half->name(), $half->name(true)], 'An address in place of a name is still an address');
    }

    #[DataProvider('databases')]
    public function testASilenceIsOneRecordUntilItsHalvesEndApart(string $uri): void
    {
        $settings = $this->pluginModule($uri, 'admins', 'admins', 'admins');
        $db = $settings->connection('admins');
        $now = Time::nowMs();
        foreach ([['a', 0, 0], ['b', $now + 3_600_000, $now - 1000]] as [$reason, $gagEnds, $muteEnds]) {
            foreach ([1 => $gagEnds, 2 => $muteEnds] as $kind => $ends) {
                $this->punish(
                    $db,
                    'sanctions',
                    [
                        'Reason' => $reason,
                        'SanctionKind' => $kind,
                        'ExpiresAt' => $ends,
                        'CreatedAt' => $now - 5000,
                        'Status' => $ends !== 0 && $ends < $now ? 1 : 0,
                    ],
                );
            }
        }
        $punishments = new Punishments($settings);
        $all = $punishments->page('comms', self::ALL, 1);
        self::assertSame(['active' => 2, 'expired' => 0, 'lifted' => 1, 'all' => 3], $all['counts']);
        $silences = $punishments->page('comms', ['kind' => 'silence'] + self::ALL, 1);
        self::assertSame(['#1+2'], array_map(static fn (Punishment $p): string => $p->number(), $silences['rows']));
        self::assertSame('silence', $punishments->find('comms', 2)?->kind, 'Either id finds it');
        self::assertSame(['gag', 'active'], [$punishments->find('comms', 3)?->kind, $punishments->find('comms', 3)?->status()]);
        self::assertSame(['mute', 'lifted'], [$punishments->find('comms', 4)?->kind, $punishments->find('comms', 4)?->status()]);
        self::assertEqualsCanonicalizing(['silence', 'gag'], $punishments->activeKinds(self::PLAYER));
        self::assertSame([], $punishments->activeKinds(self::OTHER));
    }

    #[DataProvider('databases')]
    public function testFiltersAndPages(string $uri): void
    {
        $settings = $this->pluginModule($uri, 'admins', 'admins', 'admins');
        $db = $settings->connection('admins');
        $now = Time::nowMs();
        for ($i = 0; $i < 27; $i++) {
            $this->punish(
                $db,
                'bans',
                ['CreatedAt' => $now - $i * 1000, 'GlobalBan' => $i % 2 === 0, 'ExpiresAt' => $i < 3 ? $now - 1 : 0, 'Status' => $i === 0 ? 1 : 0],
            );
        }
        $this->punish(
            $db,
            'bans',
            ['SteamId64' => (int) self::OTHER, 'PlayerName' => 'bob', 'Reason' => "x' OR 1=1 --", 'CreatedAt' => $now - 90_000_000],
        );
        $punishments = new Punishments($settings);
        $find = static fn (array $filter, int $page = 1): array => $punishments->page('bans', $filter + self::ALL, $page);

        self::assertSame(['active' => 25, 'expired' => 2, 'lifted' => 1, 'all' => 28], $find([])['counts']);
        self::assertSame([25, 3, 0], [count($find([])['rows']), count($find([], 2)['rows']), count($find([], 9)['rows'])]);
        self::assertSame([1, 28], [$find(['status' => 'lifted'])['total'], $find(['status' => 'nonsense'])['total']]);
        self::assertSame(
            [14, 14, 0],
            [$find(['scope' => 'global'])['total'], $find(['scope' => 'awp'])['total'], $find(['scope' => 'aim'])['total']],
        );
        foreach ([self::OTHER => 1, 'BOB' => 1, "x' or 1=1" => 1, '100%' => 27, '1%0' => 0, '#28' => 1] as $q => $found) {
            self::assertSame($found, $find(['q' => (string) $q])['total'], (string) $q);
        }
        self::assertCount(5, $punishments->recent(5));
        self::assertSame(
            $punishments->page('bans', ['status' => 'all', 'kind' => '', 'scope' => '', 'q' => ''], 1)['counts']['active'],
            $punishments->activeBans(),
        );
        self::assertGreaterThan(0, $punishments->activeBans());
        self::assertSame(0, $punishments->givenSince(Time::nowMs() + 60_000));
        self::assertGreaterThan(0, $punishments->givenSince(0));
    }

    #[DataProvider('databases')]
    public function testAnAdminCountsOnlyWhereTheirServersSaySo(string $uri): void
    {
        $settings = $this->pluginModule($uri, 'admins', 'admins', 'admins');
        $db = $settings->connection('admins');
        foreach ([['Moderator', ['admins.commands.ban'], ['AWP'], 50], ['VIP', ['vip'], ['aim'], 5], ['Elsewhere', ['*'], ['surf'], 100]] as [$name, $permissions, $servers, $immunity]) {
            $db->insert(
                'groups',
                ['Name' => $name, 'Permissions' => json_encode($permissions), 'Servers' => json_encode($servers), 'Immunity' => $immunity],
            );
        }
        $admin = static fn (string $id, array $servers) => $db->insert(
            'admins',
            [
                'SteamId64' => (int) $id,
                'Username' => "u$id",
                'Permissions' => '["own"]',
                'Groups' => '[" moderator ","VIP","Elsewhere","Missing"]',
                'Immunity' => 10,
                'Servers' => json_encode($servers),
            ],
        );
        $admin(self::PLAYER, ['awp', 'aim']);
        $admin(self::OTHER, []);

        $access = new AdminAccess($settings);
        self::assertSame(['Moderator', 'VIP'], $access->groupNames(self::PLAYER));
        self::assertSame(['own', 'admins.commands.ban', 'vip'], $access->permissions(self::PLAYER));
        self::assertSame(50, $access->immunity(self::PLAYER));
        self::assertSame(
            [[], [], false],
            [$access->groupNames(self::OTHER), $access->permissions(self::OTHER), $access->isAdmin(self::OTHER)],
            'No server, no admin: there is no wildcard',
        );
        self::assertSame([], $access->permissions('76561198000000009'));

        self::assertSame([], $settings->save(['gameServer' => 'AIM']));
        self::assertSame([['VIP'], ['own', 'vip']], [$access->groupNames(self::PLAYER), $access->permissions(self::PLAYER)]);

        $db->execute("UPDATE {$db->quote('groups')} SET {$db->quote('Servers')} = 'oops'");
        $this->expectExceptionMessage('not JSON');
        (new AdminAccess($settings))->permissions(self::PLAYER);
    }

    #[DataProvider('databases')]
    public function testSessionsKnowNamesAndWhoIsOnline(string $uri): void
    {
        $settings = $this->pluginModule($uri, 'admins', 'admins', 'admins');
        $db = $settings->connection('admins');
        $now = Time::nowMs();
        foreach ([[self::PLAYER, 'old_name', $now - 9_000_000, $now - 8_000_000, $now - 8_000_000], [self::PLAYER, 'New', $now - 60_000, $now, 0], [self::OTHER, 'oldXname', $now - 900_000, $now - 151_000, 0]] as [$id, $name, $from, $seen, $left]) {
            $db->insert(
                'player_sessions',
                [
                    'SteamId64' => (int) $id,
                    'PlayerName' => $name,
                    'PlayerIp' => '88.106.12.9',
                    'Server' => 'awp',
                    'ConnectedAt' => $from,
                    'LastSeenAt' => $seen,
                    'DisconnectedAt' => $left,
                ],
            );
        }
        $sessions = new Sessions($settings);
        self::assertSame([true, false], [$sessions->isOnline(self::PLAYER), $sessions->isOnline(self::OTHER)]);
        $gone = '76561198000000005';
        $db->insert(
            'player_sessions',
            [
                'SteamId64' => (int) $gone,
                'PlayerName' => 'Gone',
                'PlayerIp' => '',
                'Server' => 'awp',
                'ConnectedAt' => $now - 90_000,
                'LastSeenAt' => $now - 10_000,
                'DisconnectedAt' => $now - 10_000,
            ],
        );
        self::assertSame(
            [false, true, false],
            [$sessions->isOnline($gone), $sessions->isOnline($gone, Sessions::SAVING_MS), $sessions->isOnline($gone, 5_000)],
            'Just left: the plugins may still be saving',
        );
        self::assertSame([[self::PLAYER, 'New']], $sessions->search('OLD_N'), 'The underscore is no wildcard, and an old name finds the current one');
        self::assertEquals([self::PLAYER => 'New', self::OTHER => 'oldXname'], $sessions->names([self::PLAYER, self::OTHER, '76561198000000009']));
        self::assertSame([true, false], array_column($sessions->ofPlayer(self::PLAYER), 'online'));
    }

    #[DataProvider('databases')]
    public function testImmunityIsComparedAsThePluginDoes(string $uri): void
    {
        $settings = $this->pluginModule($uri, 'admins', 'admins', 'admins');
        $db = $settings->connection('admins');
        $db->insert('groups', ['Name' => 'Senior', 'Permissions' => '[]', 'Servers' => '["awp"]', 'Immunity' => 60]);
        $admin = static fn (string $id, int $immunity, string $groups, string $servers) => $db->insert(
            'admins',
            ['SteamId64' => (int) $id, 'Username' => $id, 'Permissions' => '[]', 'Groups' => $groups, 'Immunity' => $immunity, 'Servers' => $servers],
        );
        $admin(self::PLAYER, 50, '["senior"]', '["AWP","dm"]');
        $admin(self::OTHER, 50, '[]', '["awp","dm"]');
        $admin('76561198000000003', 0, '[]', '["dm"]');
        $access = new AdminAccess($settings);
        self::assertSame(
            [60, 60, 50, 0],
            [
                $access->immunity(self::PLAYER),
                $access->immunity(self::PLAYER, 'awp'),
                $access->immunity(self::PLAYER, 'dm'),
                $access->immunity(self::PLAYER, 'elsewhere'),
            ],
        );
        $can = static fn (string $a, string $b, ?string $server): bool => $access->canTarget($a, $b, $server);
        $third = '76561198000000003';
        self::assertSame(
            [true, false, true, true],
            [
                $can(self::PLAYER, self::OTHER, 'awp'),
                $can(self::OTHER, self::PLAYER, 'awp'),
                $can(self::OTHER, self::PLAYER, 'dm'),
                $can('76561198000000009', self::PLAYER, 'elsewhere'),
            ],
        );
        self::assertFalse($can(self::OTHER, self::PLAYER, null), 'A global one goes by the highest of each');
        foreach ([[0, true, true], [2, false, false], [3, false, true]] as [$mode, $equal, $zero]) {
            $settings->save(['immunityMode' => $mode]);
            self::assertSame(
                [true, $equal, $zero],
                [$can(self::OTHER, self::OTHER, 'dm'), $can(self::PLAYER, self::OTHER, 'dm'), $can('76561198000000009', $third, 'dm')],
                "mode $mode",
            );
        }
    }

    private function penalties(ModuleSettings $settings): Penalties
    {
        return new Penalties($settings, new AdminAccess($settings), new Sessions($settings), new Punishments($settings), new Lock(sys_get_temp_dir()));
    }

    /** @param array<string, mixed> $change */
    private function session(Connection $db, string $steamId, string $ip, array $change = []): void
    {
        $now = Time::nowMs();
        $db->insert(
            'player_sessions',
            $change + [
                'SteamId64' => (int) $steamId,
                'PlayerName' => "π $steamId",
                'PlayerIp' => $ip,
                'Server' => 'awp',
                'ConnectedAt' => $now,
                'LastSeenAt' => $now,
                'DisconnectedAt' => 0,
            ],
        );
    }

    #[DataProvider('databases')]
    public function testAPunishmentIsWrittenAsThePluginWritesIt(string $uri): void
    {
        $settings = $this->pluginModule($uri, 'admins', 'admins', 'admins');
        $db = $settings->connection('admins');
        foreach (['awp', 'dm'] as $guid) {
            $db->insert('servers', ['IP' => '', 'Port' => 0, 'Hostname' => $guid, 'GUID' => $guid, 'LastSeenAt' => 0]);
        }
        $db->insert(
            'admins',
            [
                'SteamId64' => (int) self::OTHER,
                'Username' => 'Boss',
                'Permissions' => '[]',
                'Groups' => '[]',
                'Immunity' => 5,
                'Servers' => '["awp"]',
            ],
        );
        $this->session($db, self::PLAYER, '1.2.3.4');
        $settings->save(['homeServer' => 'dm']);
        $penalties = $this->penalties($settings);
        $boss = ['id' => self::OTHER, 'name' => 'web name'];

        $before = Time::nowMs();
        $ban = $penalties->give('ban', 'STEAM_0:1:19867136', 3_600_000, ' Aimbot ', 'awp', $boss, false);
        $row = $db->one("SELECT * FROM {$db->quote('bans')}") ?? [];
        self::assertGreaterThanOrEqual($before, $row['CreatedAt']);
        self::assertSame([$row['CreatedAt'], $row['CreatedAt'] + 3_600_000], [$row['UpdatedAt'], $row['ExpiresAt']]);
        self::assertEquals(
            [
                'SteamId64' => self::PLAYER,
                'PlayerName' => 'π ' . self::PLAYER,
                'PlayerIp' => '1.2.3.4',
                'Length' => 3_600_000,
                'Reason' => 'Aimbot',
                'AdminSteamId64' => self::OTHER,
                'AdminName' => 'Boss',
                'Server' => 'awp',
                'Status' => 0,
                'BanType' => 1,
                'GlobalBan' => 0,
            ],
            array_diff_key($row, ['Id' => 1, 'CreatedAt' => 1, 'UpdatedAt' => 1, 'ExpiresAt' => 1]),
        );

        $silence = $penalties->give('silence', '76561198000000009', 0, 'Spam', null, ['id' => '76561198000000008', 'name' => 'web name'], false);
        self::assertSame(
            ['silence', 2, 'Unknown', 'web name', '', 'dm', true, 'active'],
            [
                $silence->kind,
                count($silence->ids),
                $silence->name(),
                $silence->adminName,
                $silence->ip,
                $silence->server,
                $silence->global,
                $silence->status(),
            ],
        );

        self::assertTrue($penalties->changeLength($silence, 60_000));
        $silence = (new Punishments($settings))->find('comms', $silence->ids[1]) ?? self::fail();
        self::assertSame(['silence', 60_000], [$silence->kind, $silence->length], 'Both halves change together');
        self::assertTrue($penalties->lift($silence));
        self::assertSame('lifted', (new Punishments($settings))->find('comms', $silence->ids[0])?->status());
        self::assertSame([false, false], [$penalties->lift($silence), $penalties->changeLength($silence, 0)], 'What has ended stays as it ended');
        self::assertSame('active', (new Punishments($settings))->find('bans', $ban->ids[0])?->status());
    }

    /** Admins' AsString() columns, before and after its migration to utf8mb4. */
    #[DataProvider('databases')]
    public function testEmojiGoOnlyWhereAdminsCanStoreThem(string $uri): void
    {
        $settings = $this->pluginModule($uri, 'admins', 'admins', 'admins');
        $db = $settings->connection('admins');
        $this->pluginTables($db, ['VersionInfo' => ['Version' => 'BIGINT']]);
        $boss = ['id' => self::OTHER, 'name' => 'Boss 🎯'];
        if ($db->dialect() === Dialect::MySql) {
            $db->execute('ALTER TABLE bans MODIFY AdminName NVARCHAR(255) NOT NULL, MODIFY Reason NVARCHAR(255) NOT NULL');
            self::assertSame('Boss', $this->penalties($settings)->give('ban', self::PLAYER, 0, 'Žala', null, $boss, true)->adminName);
            try {
                $this->penalties($settings)->give('ban', self::PLAYER, 0, 'Aimbot 🎯', null, $boss, true);
                self::fail('The column cannot hold it');
            } catch (InvalidArgumentException $e) {
                self::assertStringContainsString('without emoji', Texts::of($e));
            }
            $db->execute('ALTER TABLE bans MODIFY AdminName VARCHAR(255) CHARACTER SET utf8mb4 NOT NULL, MODIFY Reason VARCHAR(255) CHARACTER SET utf8mb4 NOT NULL');
            $db->insert('VersionInfo', ['Version' => 20270219000000]);
        }
        $ban = $this->penalties($settings)->give('ban', '76561198000000003', 0, 'Aimbot 🎯', null, $boss, true);
        self::assertSame(['Aimbot 🎯', 'Boss 🎯'], [$ban->reason, $ban->adminName]);
    }

    #[DataProvider('databases')]
    public function testAnAddressHoldsWhoeverIsOnItAndImmunityStopsBoth(string $uri): void
    {
        $settings = $this->pluginModule($uri, 'admins', 'admins', 'admins');
        $db = $settings->connection('admins');
        $db->insert('servers', ['IP' => '', 'Port' => 0, 'Hostname' => 'awp', 'GUID' => 'awp', 'LastSeenAt' => 0]);
        $db->insert(
            'admins',
            [
                'SteamId64' => (int) self::OTHER,
                'Username' => 'Boss',
                'Permissions' => '[]',
                'Groups' => '[]',
                'Immunity' => 5,
                'Servers' => '["awp"]',
            ],
        );
        $mod = ['id' => '76561198000000008', 'name' => 'Mod'];
        $penalties = $this->penalties($settings);

        $nobody = $penalties->give('ban', '9.9.9.9:27005', 0, 'x', 'awp', $mod, false);
        self::assertSame([false, '9.9.9.9', true], [$nobody->hasPlayer(), $nobody->ip, $nobody->isByIp()]);

        $this->session($db, self::PLAYER, '1.2.3.4');
        $this->session($db, '76561198000000007', '1.2.3.4', ['DisconnectedAt' => 5]);
        self::assertSame(self::PLAYER, $penalties->give('ban', '1.2.3.4', 0, 'x', 'awp', $mod, false)->steamId, 'The one player on it is named');

        $this->session($db, self::OTHER, '1.2.3.4');
        $count = static fn (): int => (int) $db->value("SELECT COUNT(*) FROM {$db->quote('bans')}");
        $stored = $count();
        foreach ([[self::OTHER, 'awp'], [self::OTHER, null], ['1.2.3.4', 'awp']] as [$target, $server]) {
            try {
                $penalties->give('ban', $target, 0, 'x', $server, $mod, false);
                self::fail('Immunity did not stop it');
            } catch (InvalidArgumentException $e) {
                self::assertStringStartsWith('Boss is an admin', Texts::of($e));
            }
        }
        foreach ([['nonsense', 'x', 'awp'], [self::PLAYER, ' ', 'awp'], [self::PLAYER, 'x', 'gone']] as [$target, $reason, $server]) {
            try {
                $penalties->give('ban', $target, 0, $reason, $server, $mod, false);
                self::fail("$target, $reason, $server went through");
            } catch (InvalidArgumentException) {
            }
        }
        self::assertSame($stored, $count());
        self::assertSame(self::OTHER, $penalties->give('ban', self::OTHER, 0, 'x', 'awp', $mod, true)->steamId, 'Nothing stops an owner');

        $db->insert(
            'ip_ban_exclusions',
            ['SteamId64' => (int) self::OTHER, 'PlayerName' => '', 'AdminSteamId64' => 0, 'AdminName' => '', 'CreatedAt' => 1],
        );
        $db->execute("DELETE FROM {$db->quote('bans')}");
        self::assertSame(
            self::PLAYER,
            $penalties->give('ban', '1.2.3.4', 0, 'x', 'awp', $mod, false)->steamId,
            'An IP ban does not hold whoever is excluded',
        );
    }

    /** Each of two people who ban at once has a request of their own. */
    #[DataProvider('databases')]
    public function testOneBanHoldsAPlayerInOnePlace(string $uri): void
    {
        $settings = $this->pluginModule($uri, 'admins', 'admins', 'admins');
        $db = $settings->connection('admins');
        foreach (['awp', 'dm'] as $guid) {
            $db->insert('servers', ['IP' => '', 'Port' => 0, 'Hostname' => $guid, 'GUID' => $guid, 'LastSeenAt' => 0]);
        }
        $give = fn (string $target, int $length, ?string $server, string $kind = 'ban', string $by = self::OTHER): Punishment
            => $this->penalties($settings)->give($kind, $target, $length, 'x', $server, ['id' => $by, 'name' => 'x'], true);
        $refused = static function (Punishment $ban, string $target, int $length, ?string $server) use ($give): void {
            try {
                $give($target, $length, $server, by: '76561198000000008');
            } catch (InvalidArgumentException $e) {
                self::assertStringStartsWith("Banned there already, by {$ban->number()}.", Texts::of($e));

                return;
            }
            self::fail('The player has two bans');
        };
        $hour = 3_600_000;

        $awp = $give(self::PLAYER, $hour, 'awp');
        $refused($awp, self::PLAYER, $hour, 'awp');
        $refused($awp, self::PLAYER, 0, 'awp');
        $give(self::PLAYER, $hour, 'dm');
        $give(self::OTHER, $hour, 'awp');
        self::assertTrue($this->penalties($settings)->lift($awp));
        $give(self::PLAYER, $hour, 'awp');

        $everywhere = $give(self::PLAYER, $hour, null);
        $refused($everywhere, self::PLAYER, 0, null);
        $third = '76561198000000003';
        $everywhere = $give($third, $hour, null);
        $refused($everywhere, $third, $hour, 'awp');
        $give($third, 2 * $hour, 'awp');

        $address = $give('9.9.9.9', 0, 'awp');
        $refused($address, '9.9.9.9', $hour, 'awp');
        $give('9.9.9.8', 0, 'awp');
        $this->session($db, $third, '9.9.9.7');
        $give('9.9.9.7', 0, 'awp');

        $this->punish($db, 'bans', ['SteamId64' => 76561198000000004, 'ExpiresAt' => 5, 'Length' => 5]);
        $give('76561198000000004', $hour, 'awp');
    }

    /** A silence is a gag and a mute, and adds something until both are there. */
    #[DataProvider('databases')]
    public function testOneGagAndOneMuteHoldAPlayerInOnePlace(string $uri): void
    {
        $settings = $this->pluginModule($uri, 'admins', 'admins', 'admins');
        $db = $settings->connection('admins');
        foreach (['awp', 'dm'] as $guid) {
            $db->insert('servers', ['IP' => '', 'Port' => 0, 'Hostname' => $guid, 'GUID' => $guid, 'LastSeenAt' => 0]);
        }
        $give = fn (string $kind, string $target, int $length, ?string $server): Punishment
            => $this->penalties($settings)->give($kind, $target, $length, 'x', $server, ['id' => self::OTHER, 'name' => 'x'], true);
        $refused = static function (string $numbers, string $kind, string $target, int $length, ?string $server) use ($give): void {
            try {
                $give($kind, $target, $length, $server);
            } catch (InvalidArgumentException $e) {
                self::assertStringStartsWith("In force there already, by $numbers.", Texts::of($e));

                return;
            }
            self::fail("The player has two of $kind");
        };
        $hour = 3_600_000;

        $give('ban', self::PLAYER, $hour, 'awp');
        $gag = $give('gag', self::PLAYER, $hour, 'awp');
        $refused($gag->number(), 'gag', self::PLAYER, 0, 'awp');
        $give('gag', self::PLAYER, $hour, 'dm');
        // Alike and in the same millisecond, the two would read as one silence.
        $mute = $give('mute', self::PLAYER, 2 * $hour, 'awp');
        $refused("{$gag->number()}, {$mute->number()}", 'silence', self::PLAYER, $hour, 'awp');
        self::assertTrue($this->penalties($settings)->lift($mute));
        $give('silence', self::PLAYER, $hour, 'awp');

        $third = '76561198000000003';
        $silence = $give('silence', $third, $hour, null);
        self::assertCount(2, $silence->ids);
        foreach (['gag', 'mute', 'silence'] as $kind) {
            $refused($silence->number(), $kind, $third, 0, null);
            $refused($silence->number(), $kind, $third, $hour, 'awp');
        }
        $give('gag', $third, 2 * $hour, 'awp');
        self::assertTrue($this->penalties($settings)->lift($silence));
        $give('silence', $third, $hour, null);

        $address = $give('mute', '9.9.9.9', 0, 'awp');
        $refused($address->number(), 'mute', '9.9.9.9', $hour, 'awp');
        $give('gag', '9.9.9.9', 0, 'awp');
    }
}
