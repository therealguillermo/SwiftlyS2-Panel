<?php

declare(strict_types=1);

namespace Tests\Access;

use App\Core\Access\Permissions;
use PHPUnit\Framework\TestCase;

final class PermissionsTest extends TestCase
{
    public function testFollowsSwiftlysWildcardRule(): void
    {
        self::assertTrue(Permissions::matches('*', 'admins.bans.create'));
        self::assertTrue(Permissions::matches('admins.bans.*', 'admins.bans.create.global'));
        self::assertTrue(Permissions::matches('admins.bans.create', 'admins.bans.create'));
        self::assertFalse(Permissions::matches('admins.bans.create', 'admins.bans.create.global'));
        self::assertTrue(Permissions::matches('vip.*', 'vip'));
        self::assertTrue(Permissions::matches('VIP.*', 'vip.Gold'));
        self::assertTrue(Permissions::matches('Vip', 'vip'));
        self::assertFalse(Permissions::matches('vip', 'vip.gold'));
        self::assertFalse(Permissions::matches('admins.*', 'adminsx.bans'));
        self::assertFalse(Permissions::matches('admins.*', 'admin'));
        self::assertFalse(Permissions::matches('.*', 'admins.bans'));
    }

    public function testRejectsMalformedKeys(): void
    {
        foreach (['', 'a..b', 'a*', '*.a', "a\n", '.a'] as $bad) {
            self::assertFalse(Permissions::isValid($bad), $bad);
        }
        self::assertTrue(Permissions::isValid('shop.*'));
    }
}
