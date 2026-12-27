<?php

declare(strict_types=1);

namespace Tests\Access;

use App\Core\Access\{RoleSource, Roles};
use App\Core\Auth\Authenticator;
use App\Core\Db\Connection;
use App\Core\Module\Hooks;
use App\Core\Support\Log;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\Auth\MemorySession;
use Tests\Db\DatabaseTestCase;

final class RolesTest extends DatabaseTestCase
{
    private const string OWNER = '76561198000000001';
    private const string MODERATOR = '76561198000000002';

    private bool $adminsIsDown = false;

    private function roles(Connection $db): Roles
    {
        $hooks = new Hooks(static fn () => null);
        $hooks->on('role.sources', fn (): RoleSource => new RoleSource('admins.group', 'x', fn (string $id): array => match (true) {
            $this->adminsIsDown => throw new RuntimeException('down'),
            $id === self::MODERATOR => ['Moderator'], // the seeded rule says "moderator"
            default => [],
        }));

        return new Roles($db, $this->tables(), $hooks, new Log(sys_get_temp_dir()));
    }

    /** @return list<string> */
    private function slugs(Roles $roles, ?string $steamId): array
    {
        return array_map(static fn (int $id): string => $roles->all()[$id]->slug, $roles->resolve($steamId, null)[0]);
    }

    #[DataProvider('databases')]
    public function testRulesGiveTheSeededRoles(string $uri): void
    {
        $roles = $this->roles($this->migrated($uri));
        $roles->seed(self::OWNER);
        self::assertSame(['owner', 'player'], $this->slugs($roles, self::OWNER));
        self::assertSame(['moderator', 'player'], $this->slugs($roles, self::MODERATOR));
        self::assertSame(['guest'], $this->slugs($roles, null));
    }

    #[DataProvider('databases')]
    public function testAnUnreadableSourceGrantsNothingAndIsNotRemembered(string $uri): void
    {
        $db = $this->migrated($uri);
        $roles = $this->roles($db);
        $roles->seed(self::OWNER);
        $session = new MemorySession();
        $auth = fn (): Authenticator => new Authenticator($session, $db, $this->tables(), $roles);
        self::assertTrue($auth()->signIn(self::MODERATOR, '127.0.0.1'));

        $this->adminsIsDown = true;
        self::assertFalse($auth()->user()->can('admins.bans.create'));
        $this->adminsIsDown = false;
        self::assertTrue($auth()->user()->can('admins.bans.create'), 'The answer from the outage must not be kept');
        self::assertFalse($auth()->user()->can('panel.roles'));
    }

    #[DataProvider('databases')]
    public function testALockedOutUserIsAGuest(string $uri): void
    {
        $db = $this->migrated($uri);
        $roles = $this->roles($db);
        $roles->seed(self::OWNER);
        $session = new MemorySession();
        $auth = fn (): Authenticator => new Authenticator($session, $db, $this->tables(), $roles);
        $auth()->signIn(self::OWNER, '127.0.0.1');
        self::assertTrue($auth()->user()->can('anything.at.all'));
        $db->execute('UPDATE sptest_users SET disabled = 1');
        self::assertTrue($auth()->user()->isGuest());
        self::assertFalse($auth()->signIn(self::OWNER, '127.0.0.1'));
    }

    #[DataProvider('databases')]
    public function testTheOwnerRoleCannotBeLost(string $uri): void
    {
        $roles = $this->roles($this->migrated($uri));
        $roles->seed(self::OWNER);
        $owner = (int) array_key_first($roles->all());
        $refused = 0;
        foreach ([
            fn () => $roles->delete($owner),
            fn () => $roles->save($owner, 'Owner', '#eabe54', 100, ['panel.*'], [], [['source' => 'steamid', 'value' => self::OWNER]]),
            fn () => $roles->save($owner, 'Owner', '#eabe54', 100, ['*'], [], []),
            fn () => $roles->save($owner, 'Owner', '#eabe54', 100, ['*'], [], [['source' => 'authenticated', 'value' => '']]),
        ] as $attempt) {
            try {
                $attempt();
            } catch (InvalidArgumentException) {
                $refused++;
            }
        }
        self::assertSame(4, $refused);
    }
}
