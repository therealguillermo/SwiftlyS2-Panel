<?php

declare(strict_types=1);

namespace Tests\Modules;

use App\Core\{App, Config, Installer};
use App\Core\Auth\{Authenticator, Session};
use App\Core\Db\{ConnectionManager, Migrator, PanelTables};
use App\Core\Http\{Request, Router};
use App\Core\Module\ModuleManager;
use App\Core\Support\{Cache, Log, SentForms, Time};
use Tests\Auth\MemorySession;

/** The point of the panel: any choice of modules works, with each other and alone. */
final class CombinationsTest extends PluginTestCase
{
    private const string OWNER = '76561198000000001';
    private const array MODULES = ['admins', 'economy', 'online', 'ranks', 'servers', 'shop', 'vipcore', 'weaponskins'];

    private string $folder;

    private Config $config;

    protected function setUp(): void
    {
        $this->folder = sys_get_temp_dir() . '/sp-combine-' . bin2hex(random_bytes(6));
        mkdir($this->folder);
        $uri = "sqlite://$this->folder/panel.db";
        (new Installer("$this->folder/config.php", "$this->folder/lock", $this->folder, new Log($this->folder)))->install([
            'community' => 'Test', 'url' => 'https://panel.example.com', 'owner' => self::OWNER, 'database' => $uri, 'rewrite' => true,
            'plugins' => '',
        ]);
        // Written by hand: the installer refuses SQLite for plugins, since theirs is on the game server.
        $this->config = new Config([
            'app' => ['url' => 'https://panel.example.com', 'rewrite' => true],
            'connections' => array_fill_keys(['panel', 'default', 'admins', 'cookies', 'weaponskins'], $uri),
        ]);
        $db = (new ConnectionManager($this->config))->panel();
        foreach (['admins', 'cookies', 'economy', 'ranks', 'vipcore', 'weaponskins'] as $plugin) {
            $this->pluginTables($db, require __DIR__ . "/../fixtures/plugins/$plugin.php");
        }
        $db->insert('sp_users', ['steam_id' => (int) self::OWNER, 'created_at' => Time::now()]);
        $db->insert(
            'balance',
            ['steam_id' => (int) self::OWNER, 'wallet_kind' => 'credits', 'balance' => 5, 'created_at' => Time::now(), 'updated_at' => Time::now()],
        );
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        array_map(unlink(...), glob("$this->folder/*") ?: []);
        rmdir($this->folder);
    }

    /** One request, as the owner, with the panel's files in a folder of its own. */
    private function app(string|Request $request, MemorySession $session = new MemorySession()): App
    {
        $app = new App($this->config, is_string($request) ? new Request('GET', $request) : $request);
        $c = $app->container;
        $session->set('steam_id', self::OWNER);
        $c->set(Session::class, static fn () => $session);
        $c->set(Log::class, fn () => new Log($this->folder));
        $c->set(Cache::class, fn () => new Cache($this->folder));
        $c->set(Migrator::class, fn () => new Migrator($c->get(ConnectionManager::class)->panel(), $c->get(PanelTables::class), "$this->folder/lock"));

        return $app;
    }

    public function testTheListIsComplete(): void
    {
        self::assertSame(self::MODULES, array_map(basename(...), glob(SP_ROOT . '/modules/*', GLOB_ONLYDIR) ?: []));
    }

    public function testEveryChoiceOfModulesWorks(): void
    {
        $db = (new ConnectionManager($this->config))->panel();
        for ($choice = 0; $choice < 1 << count(self::MODULES); $choice++) {
            $enabled = array_values(array_filter(self::MODULES, static fn (int $i): bool => ($choice >> $i & 1) === 1, ARRAY_FILTER_USE_KEY));
            $what = implode(' + ', $enabled) ?: 'no module';
            $db->transaction(static function () use ($db, $enabled): void {
                $db->execute('DELETE FROM sp_modules');
                foreach ($enabled as $id) {
                    $db->insert(
                        'sp_modules',
                        ['id' => $id, 'enabled' => 1, 'version' => '1', 'installed_at' => Time::now(), 'updated_at' => Time::now()],
                    );
                }
            });
            $needsCredits = in_array('shop', $enabled, true) && !in_array('economy', $enabled, true);
            foreach (['/', '/player/' . self::OWNER, '/admin'] as $path) {
                $app = $this->app($path);
                $response = $app->handle();
                self::assertSame(200, $response->status, "$path with $what");
                self::assertSame($needsCredits ? ['shop'] : [], array_keys($app->container->get(ModuleManager::class)->failed()), $what);
            }
        }
        self::assertTrue($this->app('/')->container->get(Authenticator::class)->user()->can('*'), 'Seen by the owner, who sees every panel');
        self::assertSame(
            '',
            implode('', array_map(static fn (string $f): string => (string) file_get_contents($f), glob("$this->folder/*.log") ?: [])),
            'Nothing went wrong behind the scenes',
        );
    }

    public function testADoubleClickCountsOnce(): void
    {
        self::assertNull($this->app('/')->container->get(ModuleManager::class)->enable('economy'));
        $db = (new ConnectionManager($this->config))->panel();
        $session = new MemorySession();
        $page = $this->app('/admin/economy', $session)->handle()->body;
        self::assertSame(1, preg_match('/name="_token" value="(\w+)"><input type="hidden" name="_form" value="(\w+)"/', $page, $m));
        $post = ['_token' => $m[1], SentForms::FIELD => $m[2], 'steamid' => self::OWNER, 'wallet' => 'credits', 'amount' => '100', 'do' => 'add'];
        $send = fn (array $change = []) => $this->app(new Request('POST', '/admin/economy', post: $change + $post), $session)->handle();
        $balance = static fn (): int => (int) $db->value('SELECT balance FROM balance');

        $first = $send();
        $message = $session->get('flash');
        $second = $send();
        self::assertSame([303, 303, 105], [$first->status, $second->status, $balance()]);
        self::assertSame($first->headers, $second->headers);
        self::assertSame($message, $session->get('flash'), 'The browser shows the answer to the second click');

        $session->pull('flash');
        $send();
        self::assertSame(['message' => 'That form was sent already. It was carried out once.', 'tone' => 'info'], $session->get('flash'));
        $send(['amount' => '50']);
        self::assertSame(155, $balance(), 'Another amount is another form');
        self::assertSame(419, $send(['_token' => 'wrong'])->status);
    }

    public function testEachPageWorksWithNothingButWhatItsModuleNeeds(): void
    {
        $db = (new ConnectionManager($this->config))->panel();
        foreach (self::MODULES as $id) {
            $db->execute('DELETE FROM sp_modules');
            foreach ($id === 'shop' ? ['economy', 'shop'] : [$id] as $enabled) {
                $app = $this->app('/');
                self::assertNull($app->container->get(ModuleManager::class)->enable($enabled), "$enabled on its own");
            }
            $app = $this->app('/admin/modules');
            self::assertSame(200, $app->handle()->status, "/admin/modules with $id");
            foreach ($app->container->get(ModuleManager::class)->all()[$id]->nav as $entry) {
                $path = $app->container->get(Router::class)->url($entry['route']);
                self::assertSame(200, $this->app($path)->handle()->status, $path);
            }
        }
    }
}
