<?php

declare(strict_types=1);

namespace Tests\Auth;

use App\Core\Access\{Role, RolePolicy, Roles};
use App\Core\Auth\{User, Users};
use App\Core\Module\Hooks;
use App\Core\Support\{Log, Time};
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Db\DatabaseTestCase;

final class UsersTest extends DatabaseTestCase
{
    private const string OWNER = '76561198000000001';
    private const string PLAYER = '76561198000000002';

    #[DataProvider('databases')]
    public function testFindsAddsAndGivesRolesThatEnd(string $uri): void
    {
        $db = $this->migrated($uri);
        $users = new Users($db, $this->tables());
        $roles = new Roles($db, $this->tables(), new Hooks(static fn () => null), new Log(sys_get_temp_dir()));
        $roles->seed(self::OWNER);
        $id = $users->add(self::PLAYER);
        self::assertSame($id, $users->add(self::PLAYER));
        $db->execute('UPDATE sptest_users SET persona_name = :n', ['n' => '100%_Ace']);
        self::assertSame(1, $users->count('0%_a'));
        self::assertSame(0, $users->count('100x'), '% and _ are letters here');
        self::assertCount(1, $users->page(self::PLAYER, 10, 0));

        $moderator = $this->role($roles, 'moderator');
        $users->grant($id, $moderator->id, null, Time::now(3600));
        self::assertContains($moderator->id, $roles->resolve(self::PLAYER, $id)[0]);
        self::assertArrayHasKey($moderator->id, $users->roles([$id])[$id]);
        $users->grant($id, $moderator->id, null, Time::now(-1)); // sets it anew
        self::assertNotContains($moderator->id, $roles->resolve(self::PLAYER, $id)[0]);
        self::assertSame([], $users->roles([$id]));
        $users->grant($id, $moderator->id, null, null);
        self::assertSame([$id => [$moderator->id => null]], $users->roles([$id]));
        $users->revoke($id, $moderator->id);
        self::assertSame([], $users->roles([$id]));
        $users->prefer($id, 'xx', true);
        self::assertSame('xx', $users->find($id)['locale'] ?? null);
    }

    private function role(Roles $roles, string $slug): Role
    {
        return array_column($roles->all(), null, 'slug')[$slug];
    }

    public function testNobodyGivesMoreThanTheyHave(): void
    {
        $db = $this->migrated('sqlite://:memory:');
        $roles = new Roles($db, $this->tables(), new Hooks(static fn () => null), new Log(sys_get_temp_dir()));
        $roles->seed(self::OWNER);
        $user = static fn (string $steamId, Role ...$held): User => new User(1, $steamId, '', null, array_values($held));
        $owner = $user(self::OWNER, $this->role($roles, 'owner'));
        $staff = new Role(99, 'staff', 'Staff', '#ffffff', 50, false, '', ['panel.users'], [], []);
        $helper = $user('76561198000000003', $staff);

        self::assertNull(RolePolicy::grantRefusal($owner, $this->role($roles, 'web-admin')));
        self::assertSame('users.no.owner', RolePolicy::grantRefusal($owner, $this->role($roles, 'owner')));
        self::assertSame('users.no.builtin', RolePolicy::grantRefusal($owner, $this->role($roles, 'player')));
        self::assertSame('users.no.weight', RolePolicy::grantRefusal($helper, $this->role($roles, 'server-admin')));
        self::assertSame(
            'users.no.permission',
            RolePolicy::grantRefusal($helper, $this->role($roles, 'moderator')),
            'below, but it holds what they lack',
        );

        self::assertSame('users.no.self', RolePolicy::userRefusal($owner, self::OWNER, $owner->roles, true));
        self::assertNull(RolePolicy::userRefusal($owner, self::PLAYER, [], false));
        self::assertSame('users.no.above', RolePolicy::userRefusal($helper, self::OWNER, $owner->roles, true));
        self::assertSame('users.no.above', RolePolicy::userRefusal($helper, self::PLAYER, [$staff], true));
        self::assertSame('users.no.unknown', RolePolicy::userRefusal($helper, self::PLAYER, [], false));
        self::assertNull(RolePolicy::userRefusal($helper, self::PLAYER, [], true));
    }
}
