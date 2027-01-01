<?php

declare(strict_types=1);

namespace Tests\Modules;

use App\Core\Db\Schema;
use App\Core\Module\{GameServer, ModuleSettings};
use App\Core\Query\A2S;
use App\Core\Settings;
use App\Core\Support\{Cache, Time};
use Modules\Servers\{Server, ServerList, ServerMeta};
use PHPUnit\Framework\Attributes\DataProvider;

final class ServersTest extends PluginTestCase
{
    private const string PLAYER = '76561198000000001';
    private const string ADMIN = '76561198000000002';

    /** @param array<string, array{name: string, map: string, players: int, max: int, bots: int}> $answers */
    private function servers(ModuleSettings $settings, array $answers, ?ServerMeta $meta = null): ServerList
    {
        $a2s = new class ($answers) extends A2S {
            /** @param array<string, array{name: string, map: string, players: int, max: int, bots: int}> $answers */
            public function __construct(private readonly array $answers)
            {
            }

            public function info(array $addresses, float $timeout = 1.0): array
            {
                return array_intersect_key($this->answers, array_flip($addresses));
            }
        };

        return new ServerList($settings, $a2s, new Cache('/nowhere'), $meta);
    }

    #[DataProvider('databases')]
    public function testHeartbeatQueryAndSessionsEachDecideTheirPart(string $uri): void
    {
        $settings = $this->pluginModule($uri, 'servers', 'admins', 'admins');
        $db = $settings->connection('admins');
        $now = Time::nowMs();
        foreach ([['awp', '10.0.0.1', 'Northside | AWP', $now - 60_000], ['aim', '10.0.0.2', 'Northside | Aim', $now - 149_000], ['new', '', 'Northside | New', $now], ['down', '10.0.0.3', 'Northside | Down', $now - 151_000], ['old', '10.0.0.4', 'Retired', $now - 40 * 86_400_000]] as [$guid, $ip, $name, $seen]) {
            $db->insert('servers', ['GUID' => $guid, 'IP' => $ip, 'Port' => 27015, 'Hostname' => $name, 'LastSeenAt' => $seen]);
        }
        $session = static fn (string $id, string $server, int $seen, int $left = 0) => $db->insert(
            'player_sessions',
            [
                'SteamId64' => (int) $id,
                'PlayerName' => 'π <b>👑',
                'PlayerIp' => '88.106.12.9',
                'Server' => $server,
                'ConnectedAt' => $now - 3_600_000,
                'LastSeenAt' => $seen,
                'DisconnectedAt' => $left,
            ],
        );
        $session(self::PLAYER, 'awp', $now);
        $session(self::PLAYER, 'awp', $now); // reconnected before the first session was closed
        $session(self::ADMIN, 'aim', $now);
        $session(self::PLAYER, 'aim', $now - 151_000); // the server crashed and never closed it
        $session(self::PLAYER, 'aim', $now, $now); // left
        $session(self::PLAYER, 'down', $now);

        $list = $this->servers(
            $settings,
            ['10.0.0.1:27015' => ['name' => 'x', 'map' => 'workshop/3/awp_lego_2', 'players' => 9, 'max' => 9, 'bots' => 0]],
        );
        self::assertSame([10, 9], $list->playing(), 'Only one server said how many slots it has');
        self::assertSame([1, 2], $list->answering(), 'Neither the one without an address nor those that are down should have');
        self::assertSame([0, 2], $this->servers($settings, [])->answering());
        $all = $list->all();
        /** @var array<string, Server> $by */
        $by = array_column($all, null, 'guid');
        self::assertSame(['awp', 'aim', 'new', 'down'], array_keys($by), 'Fullest first, those that are down last, the retired one gone');
        self::assertSame(
            ['a2s', 9, true, 'lego 2', 'awp'],
            [$by['awp']->source(), $by['awp']->count(), $by['awp']->isFull(), $by['awp']->mapTitle(), $by['awp']->mapClass()],
        );
        self::assertCount(1, $by['awp']->players);
        self::assertSame('π <b>👑', $by['awp']->players[0]['name']);
        self::assertSame(['sessions', 1, false], [$by['aim']->source(), $by['aim']->count(), $by['aim']->isFull()]);
        self::assertSame(['', true], [$by['new']->address(), $by['new']->online]);
        self::assertSame([false, [], 0], [$by['down']->online, $by['down']->players, $by['down']->count()]);
    }

    #[DataProvider('databases')]
    public function testAnEmptyServerThatSleepsIsOnline(string $uri): void
    {
        $settings = $this->pluginModule($uri, 'servers', 'admins', 'admins');
        $db = $settings->connection('admins');
        $now = Time::nowMs();
        foreach ([
            'asleep' => ['10.0.0.1', 'Northside | Duels', 3_600_000],
            'replaced' => ['10.0.0.1', 'Northside | Duels', 7_200_000], // the same server before it was installed again
            'gone' => ['10.0.0.2', 'Northside | Old', 3_600_000], // somebody else's server has its address now
            'silent' => ['10.0.0.3', 'Northside | Crashed', 3_600_000],
        ] as $guid => [$ip, $name, $ago]) {
            $db->insert('servers', ['GUID' => $guid, 'IP' => $ip, 'Port' => 27015, 'Hostname' => $name, 'LastSeenAt' => $now - $ago]);
        }
        $answer = ['map' => 'de_dust2', 'players' => 0, 'max' => 64, 'bots' => 2];
        $answers = ['10.0.0.1:27015' => ['name' => 'Northside | Duels'] + $answer, '10.0.0.2:27015' => ['name' => 'Elsewhere', 'players' => 9] + $answer];

        $list = $this->servers($settings, $answers);
        /** @var array<string, Server> $by */
        $by = array_column($list->all(), null, 'guid');
        self::assertSame('asleep', array_key_first($by));
        self::assertSame(
            ['asleep' => true, 'gone' => false, 'replaced' => false, 'silent' => false],
            array_map(static fn (Server $s): bool => $s->online, ['asleep' => $by['asleep'], 'gone' => $by['gone'], 'replaced' => $by['replaced'], 'silent' => $by['silent']]),
        );
        self::assertSame(['a2s', 0, 'dust2', false], [$by['asleep']->source(), $by['asleep']->count(), $by['asleep']->mapTitle(), $by['asleep']->isFull()]);
        self::assertSame([null, 0], [$by['gone']->live, $by['gone']->count()], "Nothing of somebody else's server is shown");
        self::assertSame([[0, 64], [1, 1]], [$list->playing(), $list->answering()]);

        self::assertSame([], $settings->save(['a2s' => '0']));
        self::assertSame([0, 0], $this->servers($settings, $answers)->answering(), 'Without queries only the heartbeat tells');
    }

    #[DataProvider('databases')]
    public function testTheOwnerNamesOrdersAndHidesServers(string $uri): void
    {
        $settings = $this->pluginModule($uri, 'servers', 'admins', 'admins');
        $migrate = require SP_ROOT . '/modules/servers/migrations/0001_server_meta.php';
        $migrate(new Schema($this->panel, $this->tables()));
        $db = $settings->connection('admins');
        foreach (['a', 'b', 'c'] as $i => $guid) {
            $db->insert(
                'servers',
                ['GUID' => $guid, 'IP' => "10.0.0.$i", 'Port' => 27015, 'Hostname' => "Host $guid", 'LastSeenAt' => Time::nowMs()],
            );
        }
        $meta = new ServerMeta($this->panel, $this->tables(), new Settings($this->panel, $this->tables()));
        $meta->save('b', ['name' => 'Retakes 🔥', 'mode' => 'Retakes', 'order' => 1, 'hidden' => false, 'query' => '192.168.1.5:27020']);
        $meta->save('c', ['hidden' => true] + ServerMeta::NONE);
        $meta->save('c', ['hidden' => true, 'order' => 2] + ServerMeta::NONE);
        $meta->savePictures(['de_mirage' => 'uploads/maps/x.webp']);

        $list = $this->servers(
            $settings,
            ['192.168.1.5:27020' => ['name' => 'x', 'map' => 'de_Mirage', 'players' => 0, 'max' => 10, 'bots' => 0]],
            $meta,
        );
        self::assertSame(['b', 'a'], array_column($list->all(), 'guid'), 'Its place beats the name');
        self::assertSame(['b', 'c', 'a'], array_column($list->everyone(), 'guid'));
        $b = $list->all()[0];
        self::assertSame(
            ['Retakes 🔥', 'Host b', 'Retakes', 'uploads/maps/x.webp', '10.0.0.1:27015', 10],
            [$b->hostname, $b->reported, $b->mode, $b->picture, $b->address(), $b->live['max'] ?? 0],
        );
        self::assertNull($list->find('c'));
        self::assertEquals(new GameServer('b', 'Retakes 🔥', '10.0.0.1:27015', true, 'de_Mirage', 0, 10), $b->forOthers());
    }

    #[DataProvider('databases')]
    public function testHiddenStaffStillCount(string $uri): void
    {
        $settings = $this->pluginModule($uri, 'servers', 'admins', 'admins');
        self::assertSame([], $settings->save(['hideStaff' => '1', 'a2s' => '0']));
        $db = $settings->connection('admins');
        $now = Time::nowMs();
        $db->insert('servers', ['GUID' => 'awp', 'IP' => '10.0.0.1', 'Port' => 27015, 'Hostname' => 'Northside', 'LastSeenAt' => $now]);
        $db->insert(
            'admins',
            ['SteamId64' => (int) self::ADMIN, 'Username' => 'boss', 'Permissions' => '[]', 'Groups' => '[]', 'Immunity' => 0, 'Servers' => '[]'],
        );
        foreach ([self::ADMIN, self::PLAYER] as $id) {
            $db->insert(
                'player_sessions',
                [
                    'SteamId64' => (int) $id,
                    'PlayerName' => $id,
                    'PlayerIp' => '',
                    'Server' => 'awp',
                    'ConnectedAt' => $now,
                    'LastSeenAt' => $now,
                    'DisconnectedAt' => 0,
                ],
            );
        }
        $server = $this->servers($settings, [])->find('awp');
        self::assertSame([self::PLAYER], array_column($server->players ?? [], 'steamId'));
        self::assertSame(2, $server?->count());
    }
}
