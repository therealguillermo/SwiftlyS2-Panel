<?php

declare(strict_types=1);

namespace Tests\Access;

use App\Core\Access\{Role, RolePolicy};
use App\Core\Auth\User;
use App\Core\I18n\Phrase;
use PHPUnit\Framework\TestCase;

final class RolePolicyTest extends TestCase
{
    /**
     * @param list<string> $panel
     * @param list<string> $game
     */
    private static function role(int $weight, array $panel, array $game = []): Role
    {
        return new Role($weight, "r$weight", 'R', '#ffffff', $weight, false, '', $panel, $game, []);
    }

    private static function webAdmin(): User
    {
        return new User(1, '76561198000000001', 'x', null, [self::role(80, ['panel.*', 'shop.use'], ['vip'])]);
    }

    public function testNobodyGivesWhatTheyDoNotHave(): void
    {
        $refusal = static fn (array $panel, array $game = []): ?Phrase => RolePolicy::refusal(self::webAdmin(), null, 50, $panel, $game, []);
        self::assertNull($refusal(['panel.theme', 'shop.use', 'panel.*'], ['vip']));
        self::assertNotNull($refusal(['*']));
        self::assertNotNull($refusal(['shop.*']), 'One shop key does not give the wildcard');
        self::assertNotNull($refusal([], ['admin.root']), 'Game permissions follow the same rule');
    }

    public function testNobodyEditsARoleAsHighAsTheirOwn(): void
    {
        self::assertNotNull(RolePolicy::refusal(self::webAdmin(), null, 80, [], [], []));
        self::assertNotNull(RolePolicy::refusal(self::webAdmin(), self::role(80, []), 10, [], [], []));
        self::assertNotNull(RolePolicy::refusal(self::webAdmin(), self::role(100, ['*']), 10, [], [], []));
    }

    public function testNobodyPutsThemselvesInARoleThatHoldsMore(): void
    {
        $lower = self::role(60, ['admins.bans.*'], ['admin.ban']);
        $refusal = static fn (array $links): ?Phrase => RolePolicy::refusal(
            self::webAdmin(),
            $lower,
            60,
            ['admins.bans.*', 'panel.audit'],
            ['admin.ban'],
            $links,
        );
        self::assertNull($refusal([]), 'The rest of the role can still be edited');
        self::assertNotNull($refusal([['source' => 'steamid', 'value' => '76561198000000001']]));
    }

    public function testAPluginsGroupDoesNotGiveARoleThatIsNotBelow(): void
    {
        $rule = static fn (int $weight): Role => new Role(
            $weight + 1000,
            'x',
            'Followed',
            '#ffffff',
            $weight,
            false,
            '',
            [],
            [],
            [['source' => 'vipcore.group', 'value' => 'Gold']],
        );
        $refusal = static fn (int $weight, string $group): ?Phrase => RolePolicy::rulesRefusal(
            self::webAdmin(),
            [$rule($weight)],
            ['vipcore.group' => [$group]],
        );
        self::assertNotNull($refusal(80, 'GOLD'));
        self::assertNull($refusal(79, 'GOLD'));
        self::assertNull($refusal(80, 'SILVER'));
        $owner = new User(1, '1', 'x', null, [self::role(100, ['*'])]);
        self::assertNull(RolePolicy::rulesRefusal($owner, [$rule(100)], ['vipcore.group' => ['gold']]));
    }

    public function testWhoeverManagesAModuleIsStaff(): void
    {
        $staff = static fn (string ...$panel): bool => (new User(1, '1', 'x', null, [self::role(1, array_values($panel))]))->isStaff();
        foreach (['*', 'panel.audit', 'admins.bans.create', 'vipcore.manage', 'shop.*', 'shop.ledger.view', 'weaponskins.catalog'] as $permission) {
            self::assertTrue($staff($permission), $permission);
        }
        self::assertFalse($staff('public.view', 'weaponskins.use', 'shop.use', 'profile.edit'));
    }

    public function testTheOwnerMayDoAnything(): void
    {
        $owner = new User(1, '1', 'x', null, [self::role(100, ['*'])]);
        self::assertNull(RolePolicy::refusal($owner, null, 100, ['*'], ['admin.root'], [['source' => 'authenticated', 'value' => '']]));
    }
}
