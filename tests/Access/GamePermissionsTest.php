<?php

declare(strict_types=1);

namespace Tests\Access;

use App\Core\Access\{GamePermissions, Role};
use App\Core\Module\Hooks;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class GamePermissionsTest extends TestCase
{
    private const string PLAYER = '76561198000000001';

    /** @param list<string> $game */
    private static function role(array $game): Role
    {
        return new Role(1, 'vip', 'VIP', '#f0953a', 20, false, '', ['weaponskins.use'], $game, []);
    }

    public function testRolesAndModulesAddUp(): void
    {
        $hooks = new Hooks(static fn () => null);
        $hooks->on('game.permissions', static fn (string $id): array => $id === self::PLAYER ? ['vip', 'admins.*'] : []);
        $permissions = new GamePermissions($hooks);

        self::assertSame([['vip', 'skins.gold', 'admins.*'], true], $permissions->of(self::PLAYER, [self::role(['vip', 'skins.gold'])]));
        self::assertSame([[], true], $permissions->of('76561198000000002', []), 'A panel permission is not a game permission');
    }

    public function testAModuleThatFailsAddsNothingAndIsReported(): void
    {
        $hooks = new Hooks(static fn () => null);
        $hooks->on('game.permissions', static fn (string $id): array => throw new RuntimeException('down'));

        self::assertSame([['vip'], false], (new GamePermissions($hooks))->of(self::PLAYER, [self::role(['vip'])]));
    }
}
