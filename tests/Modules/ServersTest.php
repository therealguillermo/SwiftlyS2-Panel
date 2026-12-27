<?php

declare(strict_types=1);

namespace Tests\Modules;

use App\Core\Module\ModuleSettings;
use App\Core\Query\A2S;
use App\Core\Support\{Cache, Time};
use Modules\Servers\{Server, ServerList};
use PHPUnit\Framework\Attributes\DataProvider;

final class ServersTest extends PluginTestCase
{
    private const string PLAYER = '76561198000000001';
    private const string ADMIN = '76561198000000002';

    /** @param array<string, array{name: string, map: string, players: int, max: int, bots: int}> $answers */
    private function servers(ModuleSettings $settings, array $answers): ServerList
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

        return new ServerList($settings, $a2s, new Cache('/nowhere'));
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
        $session = static fn (string $id, string $server, int $seen, int $left = 0) => $db->insert('player_sessions', ['SteamId64' => (int) $id, 'PlayerName' => 'π <b>👑', 'PlayerIp' => '88.106.12.9', 'Server' => $server, 'ConnectedAt' => $now - 3_600_000, 'LastSeenAt' => $seen, 'DisconnectedAt' => $left]);
        $session(self::PLAYER, 'awp', $now);
        $session(self::PLAYER, 'awp', $now); // reconnected before the first session was closed
        $session(self::ADMIN, 'aim', $now);
        $session(self::PLAYER, 'aim', $now - 151_000); // the server crashed and never closed it
        $session(self::PLAYER, 'aim', $now, $now); // left
        $session(self::PLAYER, 'down', $now);

        $list = $this->servers($settings, ['10.0.0.1:27015' => ['name' => 'x', 'map' => 'workshop/3/awp_lego_2', 'players' => 9, 'max' => 9, 'bots' => 0]]);
        self::assertSame([10, 9], $list->playing(), 'Only one server said how many slots it has');
        $all = $list->all();
        /** @var array<string, Server> $by */
        $by = array_column($all, null, 'guid');
        self::assertSame(['awp', 'aim', 'new', 'down'], array_keys($by), 'Fullest first, those that are down last, the retired one gone');
        self::assertSame(['a2s', 9, true, 'lego 2', 'awp'], [$by['awp']->source(), $by['awp']->count(), $by['awp']->isFull(), $by['awp']->mapTitle(), $by['awp']->mapClass()]);
        self::assertCount(1, $by['awp']->players);
        self::assertSame('π <b>👑', $by['awp']->players[0]['name']);
        self::assertSame(['sessions', 1, false], [$by['aim']->source(), $by['aim']->count(), $by['aim']->isFull()]);
        self::assertSame(['', true], [$by['new']->address(), $by['new']->online]);
        self::assertSame([false, [], 0], [$by['down']->online, $by['down']->players, $by['down']->count()]);
    }

    #[DataProvider('databases')]
    public function testHiddenStaffStillCount(string $uri): void
    {
        $settings = $this->pluginModule($uri, 'servers', 'admins', 'admins');
        self::assertSame([], $settings->save(['hideStaff' => '1', 'a2s' => '0']));
        $db = $settings->connection('admins');
        $now = Time::nowMs();
        $db->insert('servers', ['GUID' => 'awp', 'IP' => '10.0.0.1', 'Port' => 27015, 'Hostname' => 'Northside', 'LastSeenAt' => $now]);
        $db->insert('admins', ['SteamId64' => (int) self::ADMIN, 'Username' => 'boss', 'Permissions' => '[]', 'Groups' => '[]', 'Immunity' => 0, 'Servers' => '[]']);
        foreach ([self::ADMIN, self::PLAYER] as $id) {
            $db->insert('player_sessions', ['SteamId64' => (int) $id, 'PlayerName' => $id, 'PlayerIp' => '', 'Server' => 'awp', 'ConnectedAt' => $now, 'LastSeenAt' => $now, 'DisconnectedAt' => 0]);
        }
        $server = $this->servers($settings, [])->find('awp');
        self::assertSame([self::PLAYER], array_column($server->players ?? [], 'steamId'));
        self::assertSame(2, $server?->count());
    }
}
