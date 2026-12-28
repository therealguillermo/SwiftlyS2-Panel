<?php

declare(strict_types=1);

namespace Tests\Module;

use App\Core\{Config, Container, Settings};
use App\Core\Db\{Connection, ConnectionManager};
use App\Core\Http\Router;
use App\Core\I18n\Translator;
use App\Core\Module\{Hooks, ModuleManager};
use App\Core\Support\{Log, Time};
use App\Core\View\Engine;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Db\DatabaseTestCase;

final class ModuleManagerTest extends DatabaseTestCase
{
    /** @var list<string> */
    private array $hookErrors = [];

    private Hooks $hooks;

    private ConnectionManager $connections;

    public static function setUpBeforeClass(): void
    {
        foreach (['demo', 'broken'] as $id) {
            require_once __DIR__ . "/../fixtures/modules/$id/Module.php";
        }
    }

    private function manager(Connection $db, string $uri, string $folder = 'modules'): ModuleManager
    {
        $this->hookErrors = [];
        $this->hooks = new Hooks(function (string $module, string $hook): void {
            $this->hookErrors[] = "$module $hook";
        });
        $this->connections ??= new ConnectionManager(new Config(['connections' => ['default' => $uri]]));

        return new ModuleManager(
            __DIR__ . "/../fixtures/$folder",
            $db,
            $this->tables(),
            new Settings($db, $this->tables()),
            $this->connections,
            $this->migrator($db),
            $this->hooks,
            new Engine(__DIR__),
            new Translator(SP_ROOT . '/app/lang', new Log(sys_get_temp_dir())),
            new Log(sys_get_temp_dir()),
        );
    }

    #[DataProvider('databases')]
    public function testEnablingNeedsThePluginsTablesAndColumns(string $uri): void
    {
        $db = $this->migrated($uri);
        $manager = $this->manager($db, $uri);
        self::assertStringContainsString('sptest_demo_scores', (string) $manager->enable('demo'));

        $plugin = $this->connections->get('default');
        $plugin->execute('CREATE TABLE sptest_demo_scores (steam_id BIGINT NOT NULL)');
        self::assertNotNull($manager->enable('demo'), 'A missing column must be noticed');
        self::assertSame('fail', $manager->preview('demo')->status());

        $plugin->execute('DROP TABLE sptest_demo_scores');
        $plugin->execute('CREATE TABLE sptest_demo_scores (steam_id BIGINT NOT NULL, score INTEGER NOT NULL)');
        self::assertSame('warn', $manager->preview('demo')->status());
        self::assertSame([], $manager->enabledIds(), 'A preview enables nothing');
        self::assertNull($manager->enable('demo'));
        self::assertSame('warn', $manager->health('demo')->status(), 'No ledger is a warning, not a failure');

        $router = new Router();
        $manager->boot(new Container(), $router);
        self::assertSame('/demo', $router->url('demo.index'));

        self::assertNull($manager->disable('demo'));
        self::assertSame([], $manager->enabledIds());
        $plugin->execute('DROP TABLE sptest_demo_scores');
    }

    #[DataProvider('databases')]
    public function testABrokenOrMissingModuleDoesNotStopTheOthers(string $uri): void
    {
        $db = $this->migrated($uri);
        foreach (['broken', 'demo', 'gone'] as $id) {
            $db->insert(
                'sptest_modules',
                ['id' => $id, 'enabled' => 1, 'version' => '1', 'installed_at' => Time::now(), 'updated_at' => Time::now()],
            );
        }
        $manager = $this->manager($db, $uri);
        $manager->boot(new Container(), new Router());
        self::assertTrue($manager->isRunning('demo'));
        self::assertSame(['broken', 'gone'], array_keys($manager->failed()));
        self::assertSame(['badjson'], array_keys($manager->invalid()));

        // A failing listener is left out, and callers that must know can tell.
        self::assertSame([[['7', 'demo bob']]], $this->hooks->collect('player.search', 'bob'));
        self::assertSame([[], false], $this->hooks->ask('player.name', [['7']]));
        self::assertSame(['demo player.name'], $this->hookErrors);
    }

    #[DataProvider('databases')]
    public function testSettingsAndTableNamesFollowTheManifest(string $uri): void
    {
        $db = $this->migrated($uri);
        $settings = $this->manager($db, $uri)->settings('demo');
        self::assertSame(['tablePrefix', 'limit', 'nope'], array_keys($settings->save(['tablePrefix' => 'a;b', 'limit' => 'many', 'nope' => '1'])));
        foreach (['awp', 'awp_', '_awp'] as $prefix) {
            self::assertSame([], $settings->save(['tablePrefix' => $prefix, 'limit' => '25']));
            self::assertSame('awp_ranks_players', $settings->table('{affix:ranks_players}'));
        }
        self::assertSame(25, $settings->int('limit'));

        $settings->save(['tablePrefix' => str_repeat('x', 60)]);
        $long = str_repeat('x', 60) . '_ranks_players';
        self::assertSame(substr($long, 0, 54) . '_' . substr(hash('sha256', $long), 0, 8), $settings->table('{affix:ranks_players}'));
    }

    public function testAServiceHasOneProviderAndTheModuleThatNeedsItNeverNamesIt(): void
    {
        foreach (['Bank', 'Vault', 'Spender'] as $name) {
            class_alias(\Modules\Demo\Module::class, "Modules\\$name\\Module");
        }
        $db = $this->migrated('sqlite://:memory:');
        $manager = $this->manager($db, 'sqlite://:memory:', 'services');
        self::assertSame('It needs a module that provides credits. Enable one of these first: Bank, Vault.', $manager->enable('spender'));
        self::assertNull($manager->enable('vault'));
        self::assertNull($manager->enable('spender'));
        self::assertSame('Vault already provides credits. Disable that first.', $manager->enable('bank'));
        self::assertSame('Spender needs it. Disable that first.', $manager->disable('vault'));
        self::assertNull($manager->enable('vault'), 'It is not in its own way');

        // Both on, as after a restored backup: neither runs, for nobody can say whose credits would be spent.
        $db->insert('sptest_modules', ['id' => 'bank', 'enabled' => 1, 'version' => '1', 'installed_at' => Time::now(), 'updated_at' => Time::now()]);
        $manager = $this->manager($db, 'sqlite://:memory:', 'services');
        $manager->boot(new Container(), new Router());
        self::assertSame(['bank', 'vault'], array_keys($manager->failed()));
        self::assertNull($manager->disable('bank'), 'One of the two can always go');
    }
}
