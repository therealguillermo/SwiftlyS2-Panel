<?php

declare(strict_types=1);

namespace Tests\Modules;

use App\Core\Db\Connection;
use App\Core\Support\Time;
use Modules\Admins\{AdminAccess, Punishment, Punishments, Sessions};
use PHPUnit\Framework\Attributes\DataProvider;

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
        $row = ['id' => 5, 'last_id' => 5, 'first_kind' => 0, 'last_kind' => 0, 'steam_id' => self::PLAYER, 'player_name' => '88.106.12.9', 'player_ip' => '', 'type' => 1, 'reason' => '', 'admin_steam_id' => '0', 'admin_name' => '', 'server' => '', 'is_global' => 0, 'length' => 86_400_000, 'created_at' => $now - 43_200_000];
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
                $this->punish($db, 'sanctions', ['Reason' => $reason, 'SanctionKind' => $kind, 'ExpiresAt' => $ends, 'CreatedAt' => $now - 5000, 'Status' => $ends !== 0 && $ends < $now ? 1 : 0]);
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
            $this->punish($db, 'bans', ['CreatedAt' => $now - $i * 1000, 'GlobalBan' => $i % 2 === 0, 'ExpiresAt' => $i < 3 ? $now - 1 : 0, 'Status' => $i === 0 ? 1 : 0]);
        }
        $this->punish($db, 'bans', ['SteamId64' => (int) self::OTHER, 'PlayerName' => 'bob', 'Reason' => "x' OR 1=1 --", 'CreatedAt' => $now - 90_000_000]);
        $punishments = new Punishments($settings);
        $find = static fn (array $filter, int $page = 1): array => $punishments->page('bans', $filter + self::ALL, $page);

        self::assertSame(['active' => 25, 'expired' => 2, 'lifted' => 1, 'all' => 28], $find([])['counts']);
        self::assertSame([25, 3, 0], [count($find([])['rows']), count($find([], 2)['rows']), count($find([], 9)['rows'])]);
        self::assertSame([1, 28], [$find(['status' => 'lifted'])['total'], $find(['status' => 'nonsense'])['total']]);
        self::assertSame([14, 14, 0], [$find(['scope' => 'global'])['total'], $find(['scope' => 'awp'])['total'], $find(['scope' => 'aim'])['total']]);
        foreach ([self::OTHER => 1, 'BOB' => 1, "x' or 1=1" => 1, '100%' => 27, '1%0' => 0, '#28' => 1] as $q => $found) {
            self::assertSame($found, $find(['q' => (string) $q])['total'], (string) $q);
        }
        self::assertCount(5, $punishments->recent(5));
    }

    #[DataProvider('databases')]
    public function testAnAdminCountsOnlyWhereTheirServersSaySo(string $uri): void
    {
        $settings = $this->pluginModule($uri, 'admins', 'admins', 'admins');
        $db = $settings->connection('admins');
        foreach ([['Moderator', ['admins.commands.ban'], ['AWP'], 50], ['VIP', ['vip'], ['aim'], 5], ['Elsewhere', ['*'], ['surf'], 100]] as [$name, $permissions, $servers, $immunity]) {
            $db->insert('groups', ['Name' => $name, 'Permissions' => json_encode($permissions), 'Servers' => json_encode($servers), 'Immunity' => $immunity]);
        }
        $admin = static fn (string $id, array $servers) => $db->insert('admins', ['SteamId64' => (int) $id, 'Username' => "u$id", 'Permissions' => '["own"]', 'Groups' => '[" moderator ","VIP","Elsewhere","Missing"]', 'Immunity' => 10, 'Servers' => json_encode($servers)]);
        $admin(self::PLAYER, ['awp', 'aim']);
        $admin(self::OTHER, []);

        $access = new AdminAccess($settings);
        self::assertSame(['Moderator', 'VIP'], $access->groupNames(self::PLAYER));
        self::assertSame(['own', 'admins.commands.ban', 'vip'], $access->permissions(self::PLAYER));
        self::assertSame(50, $access->immunity(self::PLAYER));
        self::assertSame([[], [], false], [$access->groupNames(self::OTHER), $access->permissions(self::OTHER), $access->isAdmin(self::OTHER)], 'No server, no admin: there is no wildcard');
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
            $db->insert('player_sessions', ['SteamId64' => (int) $id, 'PlayerName' => $name, 'PlayerIp' => '88.106.12.9', 'Server' => 'awp', 'ConnectedAt' => $from, 'LastSeenAt' => $seen, 'DisconnectedAt' => $left]);
        }
        $sessions = new Sessions($settings);
        self::assertSame([true, false], [$sessions->isOnline(self::PLAYER), $sessions->isOnline(self::OTHER)]);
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
        $admin = static fn (string $id, int $immunity, string $groups, string $servers) => $db->insert('admins', ['SteamId64' => (int) $id, 'Username' => $id, 'Permissions' => '[]', 'Groups' => $groups, 'Immunity' => $immunity, 'Servers' => $servers]);
        $admin(self::PLAYER, 50, '["senior"]', '["AWP","dm"]');
        $admin(self::OTHER, 50, '[]', '["awp","dm"]');
        $admin('76561198000000003', 0, '[]', '["dm"]');
        $access = new AdminAccess($settings);
        self::assertSame([60, 60, 50, 0], [$access->immunity(self::PLAYER), $access->immunity(self::PLAYER, 'awp'), $access->immunity(self::PLAYER, 'dm'), $access->immunity(self::PLAYER, 'elsewhere')]);
        $can = static fn (string $a, string $b, ?string $server): bool => $access->canTarget($a, $b, $server);
        $third = '76561198000000003';
        self::assertSame([true, false, true, true], [$can(self::PLAYER, self::OTHER, 'awp'), $can(self::OTHER, self::PLAYER, 'awp'), $can(self::OTHER, self::PLAYER, 'dm'), $can('76561198000000009', self::PLAYER, 'elsewhere')]);
        self::assertFalse($can(self::OTHER, self::PLAYER, null), 'A global one goes by the highest of each');
        foreach ([[0, true, true], [2, false, false], [3, false, true]] as [$mode, $equal, $zero]) {
            $settings->save(['immunityMode' => $mode]);
            self::assertSame([true, $equal, $zero], [$can(self::OTHER, self::OTHER, 'dm'), $can(self::PLAYER, self::OTHER, 'dm'), $can('76561198000000009', $third, 'dm')], "mode $mode");
        }
    }
}
