<?php

declare(strict_types=1);

namespace Tests\Modules;

use App\Core\{Config, Settings};
use App\Core\Access\Presence;
use App\Core\Db\ConnectionManager;
use App\Core\Module\{Hooks, Manifest, ModuleSettings};
use App\Core\Query\A2S;
use App\Core\Support\Cache;
use Modules\Online\EmptyServers;

final class OnlineTest extends PluginTestCase
{
    private string $folder;

    protected function setUp(): void
    {
        $this->folder = sys_get_temp_dir() . '/sp-online-' . bin2hex(random_bytes(6));
        mkdir($this->folder);
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), glob("$this->folder/*") ?: []);
        rmdir($this->folder);
        parent::tearDown();
    }

    public function testOnlyServersThatAllStayEmptyMeanThatAPlayerIsGone(): void
    {
        $settings = new ModuleSettings(
            Manifest::read(SP_ROOT . '/modules/online'),
            new Settings($this->migrated('sqlite://:memory:'), $this->tables()),
            new ConnectionManager(new Config([])),
        );
        $a2s = new class () extends A2S {
            /** @var array<string, int> */
            public array $players = [];

            public int $asked = 0;

            public function info(array $addresses, float $timeout = 1.0): array
            {
                $this->asked++;

                return array_map(
                    static fn (int $n): array => ['name' => '', 'map' => '', 'players' => $n, 'max' => 10, 'bots' => 0],
                    array_intersect_key($this->players, array_flip($addresses)),
                );
            }
        };
        $at = function (int $now) use ($settings, $a2s): bool {
            return (new EmptyServers($settings, $a2s, new Cache($this->folder)))->areEmpty($now); // a new request each time
        };
        self::assertFalse($at(0), 'No server is listed');

        $settings->save(['servers' => '["10.0.0.1:27015", "cs.example.com:27016"]']);
        $a2s->players = ['10.0.0.1:27015' => 0, 'cs.example.com:27016' => 0];
        self::assertSame([false, false, true, true], [$at(100), $at(129), $at(130), $at(131)], 'After half a minute');
        self::assertSame(2, $a2s->asked, 'Not again within three seconds');

        $a2s->players['10.0.0.1:27015'] = 1;
        self::assertFalse($at(140));
        $a2s->players['10.0.0.1:27015'] = 0;
        self::assertSame([false, true], [$at(150), $at(180)], 'Whoever was on has had time to be saved');
        self::assertSame([false, true], [$at(400), $at(430)], 'Nobody looked for minutes');

        unset($a2s->players['cs.example.com:27016']);
        self::assertFalse($at(440), 'One does not answer');
        $a2s->players['cs.example.com:27016'] = 0;
        self::assertSame([false, true], [$at(450), $at(480)]);
        $settings->save(['servers' => '["10.0.0.1:27015"]']);
        self::assertFalse($at(481), 'Another list of servers starts anew');
        $settings->save(['servers' => '["10.0.0.1:27015", "10.0.0.2"]']);
        self::assertSame([false, false], [$at(490), $at(530)], 'A mistyped address is not left out in silence');
        self::assertSame(
            [['a:1'], ['"a:0"', '"a:65536"', '"udp:\/\/a:1"', '7']],
            EmptyServers::read(['a:1', 'a:0', 'a:65536', 'udp://a:1', 7, 'a:1']),
        );
    }

    public function testItNeverOverrulesAModuleThatSeesThePlayer(): void
    {
        foreach ([[[false], true], [[null], null], [[true, false], false], [[false, null], true], [[], null]] as [$answers, $isGone]) {
            $hooks = new Hooks(static fn () => null);
            foreach ($answers as $answer) {
                $hooks->on('player.online', static fn (): ?bool => $answer);
            }
            self::assertSame($isGone, (new Presence($hooks))->isGone('76561198000000001'));
        }
    }
}
