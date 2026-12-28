<?php

declare(strict_types=1);

namespace Tests\Steam;

use App\Core\Db\Connection;
use App\Core\Settings;
use App\Core\Steam\SteamProfiles;
use App\Core\View\{Avatars, Engine};
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\Db\DatabaseTestCase;
use Tests\Support\FakeHttp;

final class SteamProfilesTest extends DatabaseTestCase
{
    private const string ACE = '76561198000000001';
    private const string GONE = '76561198000000002';
    private const string HASH = 'fef49e7fa7e1997310d705b2a6158ff8dc1cdfeb';

    private FakeHttp $http;

    private function profiles(Connection $db, string $key = 'KEY'): SteamProfiles
    {
        $this->http = new FakeHttp(static fn (string $url): string => (string) json_encode(['response' => str_contains($url, 'Vanity')
            ? ['success' => 1, 'steamid' => self::ACE]
            : ['players' => [['steamid' => self::ACE, 'personaname' => '<b>Ace</b> 🎯', 'avatarhash' => self::HASH]]]]));
        $settings = new Settings($db, $this->tables());
        $key === '' || $settings->set('steam', 'api_key', $key);

        return new SteamProfiles($db, $this->tables(), $settings, $this->http);
    }

    #[DataProvider('databases')]
    public function testAPageQueuesWhomItDoesNotKnowAndTheTaskAsksSteam(string $uri): void
    {
        $db = $this->migrated($uri);
        $profiles = $this->profiles($db);
        $db->insert('sptest_users', ['steam_id' => (int) self::ACE, 'created_at' => '2026-01-01 00:00:00']);
        $page = (new Avatars($profiles))->fill(Avatars::mark(self::ACE, 'A', true) . Avatars::mark(self::GONE, 'G', false));
        self::assertSame('AG', $page);
        self::assertSame([], $this->http->asked, 'a page never waits for Steam');

        $profiles->refreshOldest();
        self::assertCount(1, $this->http->asked);
        self::assertSame([self::ACE => '<b>Ace</b> 🎯'], $profiles->names([self::ACE, self::GONE, 'x', '1 OR 1=1']));
        self::assertSame('<b>Ace</b> 🎯', $db->value('SELECT persona_name FROM sptest_users'));
        $page = (new Avatars($profiles))->fill(Avatars::mark(self::ACE, 'A', true) . Avatars::mark(self::GONE, 'G', false));
        self::assertStringContainsString('https://avatars.steamstatic.com/' . self::HASH . '_full.jpg', $page);
        self::assertStringEndsWith('>G', $page);

        $profiles->refreshOldest();
        self::assertCount(1, $this->http->asked, 'both are fresh, also the one Steam does not know');
    }

    #[DataProvider('databases')]
    public function testWithoutAKeyNothingIsSentOrStored(string $uri): void
    {
        $db = $this->migrated($uri);
        $profiles = $this->profiles($db, '');
        self::assertSame('A', (new Avatars($profiles))->fill(Avatars::mark(self::ACE, 'A', false)));
        $profiles->refreshOldest();
        self::assertNull($profiles->resolve('ace'));
        self::assertSame([], $this->http->asked);
        self::assertSame(0, (int) $db->value('SELECT COUNT(*) FROM sptest_steam_profiles'));
    }

    public function testVanityNamesAndRefusedKeys(): void
    {
        $profiles = $this->profiles($this->migrated('sqlite://:memory:'));
        self::assertSame(self::ACE, $profiles->resolve('ace'));
        self::assertNull($profiles->resolve('../x?'));
        self::assertFalse($profiles->refuses('GOOD'));
        $this->http->answer = static fn (): string => throw new RuntimeException('', 403);
        self::assertTrue($profiles->refuses('BAD'));
        $this->http->answer = static fn (): string => throw new RuntimeException('', 0);
        self::assertFalse($profiles->refuses('GOOD'), 'an outage says nothing about the key');
    }

    public function testANameCannotForgeAPicture(): void
    {
        $views = new Engine(SP_ROOT . '/app/views');
        $views->share('e', $views->e(...));
        $html = (string) $views->partial('partials/avatar', ['name' => '<!--avatar:' . self::ACE . ':full-->', 'steamId' => self::ACE]);
        self::assertSame(1, substr_count($html, '<!--avatar:'));
        // Somebody of whom nothing but the SteamID is known is not worth asking Steam about: anyone can type one.
        self::assertStringNotContainsString('<!--', (string) $views->partial('partials/avatar', ['name' => self::ACE, 'steamId' => self::ACE]));
    }
}
