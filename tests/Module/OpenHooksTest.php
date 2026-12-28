<?php

declare(strict_types=1);

namespace Tests\Module;

use App\Core\Audit;
use App\Core\Auth\User;
use App\Core\Module\{Change, GameServer, GameServers, Hooks};
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Db\DatabaseTestCase;

final class OpenHooksTest extends DatabaseTestCase
{
    #[DataProvider('databases')]
    public function testWhatTheAuditLogRecordsIsToldOnce(string $uri): void
    {
        $audit = new Audit($this->migrated($uri), $this->tables());
        $audit->record(new User(1, '76561198000000001', 'x', null, []), '10.0.0.1', 'duels.reset', 'player', '76561198000000002', ['points' => 5]);
        self::assertEquals([new Change('duels.reset', '76561198000000001', 'player', '76561198000000002', ['points' => 5])], $audit->takeNew());
        self::assertSame([], $audit->takeNew());
        self::assertSame(1, $audit->count());
    }

    public function testServersComeFromWhoeverKnowsThem(): void
    {
        $failed = [];
        $hooks = new Hooks(static function (string $module, string $hook) use (&$failed): void {
            $failed[] = $hook;
        });
        self::assertSame([], (new GameServers($hooks))->all());

        $hooks->on('game.servers', static fn (): array => [new GameServer('1', 'Late'), new GameServer('2', 'Aim')], 200);
        $hooks->on('game.servers', static fn (): array => [new GameServer('1', 'AWP', slots: 10)]);
        $hooks->on('game.servers', static fn () => throw new \RuntimeException());
        $hooks->on('game.servers', static fn (): string => 'nonsense');
        $servers = new GameServers($hooks);
        self::assertSame(['AWP', 'Aim'], array_column($servers->all(), 'name'));
        self::assertSame([10, null], [$servers->find('1')?->slots, $servers->find('2')?->slots]);
        self::assertNull($servers->find('3'));
        self::assertSame(['game.servers'], array_values(array_unique($failed)));
    }
}
