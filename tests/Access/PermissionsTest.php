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
        self::assertFalse(Permissions::matches('admins.bans.*', 'admins.bans'));
        self::assertFalse(Permissions::matches('admins.*', 'adminsx.bans'));
    }

    public function testRejectsMalformedKeys(): void
    {
        foreach (['', 'a..b', 'a*', '*.a', "a\n", '.a'] as $bad) {
            self::assertFalse(Permissions::isValid($bad), $bad);
        }
        self::assertTrue(Permissions::isValid('shop.*'));
    }
}
