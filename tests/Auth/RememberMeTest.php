<?php

declare(strict_types=1);

namespace Tests\Auth;

use App\Core\Access\Roles;
use App\Core\Auth\{Authenticator, Users};
use App\Core\Db\Connection;
use App\Core\Module\Hooks;
use App\Core\Support\{Log, Time};
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Db\DatabaseTestCase;

final class RememberMeTest extends DatabaseTestCase
{
    private const string PLAYER = '76561198000000001';

    private function auth(Connection $db, MemorySession $session, MemoryRemember $remember): Authenticator
    {
        return new Authenticator(
            $session,
            $db,
            $this->tables(),
            new Roles($db, $this->tables(), new Hooks(static fn () => null), new Log(sys_get_temp_dir())),
            $remember,
        );
    }

    #[DataProvider('databases')]
    public function testADeviceSignsInAgainUntilItIsForgotten(string $uri): void
    {
        $db = $this->migrated($uri);
        $phone = new MemoryRemember($db, $this->tables(), '/', false);
        self::assertTrue($this->auth($db, new MemorySession(), $phone)->signIn(self::PLAYER, '192.0.2.1', 'Phone'));
        self::assertNotNull($phone->cookie);
        self::assertStringNotContainsString((string) $phone->cookie, (string) json_encode($db->all('SELECT * FROM sptest_sessions')));

        $later = new MemorySession(); // the browser was closed
        $user = $this->auth($db, $later, $phone)->user();
        self::assertSame(self::PLAYER, $user->steamId);

        // Signed out from elsewhere: the running session ends too, not only the cookie.
        self::assertCount(1, $phone->devices((int) $user->id));
        $phone->forget((int) $user->id);
        self::assertTrue($this->auth($db, $later, $phone)->user()->isGuest());
        self::assertTrue($this->auth($db, new MemorySession(), $phone)->user()->isGuest());
    }

    #[DataProvider('databases')]
    public function testOnlyWhoAsksIsRemembered(string $uri): void
    {
        $db = $this->migrated($uri);
        $device = new MemoryRemember($db, $this->tables(), '/', false);
        $session = new MemorySession();
        $this->auth($db, $session, $device)->signIn(self::PLAYER, '192.0.2.1');
        self::assertNull($device->cookie);
        self::assertFalse($this->auth($db, $session, $device)->user()->isGuest());
        self::assertTrue($this->auth($db, new MemorySession(), $device)->user()->isGuest());
    }

    #[DataProvider('databases')]
    public function testExpiredLockedOutAndSignedOutDevicesDoNotCount(string $uri): void
    {
        $db = $this->migrated($uri);
        $device = new MemoryRemember($db, $this->tables(), '/', false);
        $users = new Users($db, $this->tables());
        $this->auth($db, new MemorySession(), $device)->signIn(self::PLAYER, '192.0.2.1', '');
        $id = $users->add(self::PLAYER);
        $guest = fn (): bool => $this->auth($db, new MemorySession(), $device)->user()->isGuest();
        self::assertFalse($guest());
        $users->lock($id, true);
        self::assertTrue($guest());
        $users->lock($id, false);
        $db->execute('UPDATE sptest_sessions SET expires_at = :at', ['at' => Time::now(-1)]);
        self::assertTrue($guest());
        $device->sweep();
        self::assertSame(0, (int) $db->value('SELECT COUNT(*) FROM sptest_sessions'));

        $session = new MemorySession();
        $this->auth($db, $session, $device)->signIn(self::PLAYER, '192.0.2.1', '');
        $this->auth($db, $session, $device)->signOut();
        self::assertNull($device->cookie);
        self::assertSame(0, (int) $db->value('SELECT COUNT(*) FROM sptest_sessions'));
    }
}
