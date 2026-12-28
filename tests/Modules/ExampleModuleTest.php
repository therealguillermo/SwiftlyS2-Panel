<?php

declare(strict_types=1);

namespace Tests\Modules;

use App\Core\{Config, Container, Settings};
use App\Core\Db\ConnectionManager;
use App\Core\Http\Router;
use App\Core\I18n\Translator;
use App\Core\Module\{Hooks, ModuleManager};
use App\Core\Support\Log;
use App\Core\View\Engine;
use Modules\Playtime\Players;
use PHPUnit\Framework\Attributes\DataProvider;

/** docs/examples is what people start from, so it has to work. */
final class ExampleModuleTest extends PluginTestCase
{
    private const string PLAYER = '76561198000000001';

    public static function setUpBeforeClass(): void
    {
        foreach (['Module', 'src/Players', 'src/PlaytimeController'] as $file) {
            require_once SP_ROOT . "/docs/examples/playtime/$file.php";
        }
    }

    #[DataProvider('databases')]
    public function testTheExampleDoesWhatTheGuideSays(string $uri): void
    {
        $db = $this->migrated($uri);
        $connections = new ConnectionManager(new Config(['connections' => ['default' => $uri]]));
        $plugin = $connections->get('default');
        $log = new Log(sys_get_temp_dir());
        $hooks = new Hooks(static fn (string $module, string $hook, \Throwable $e) => throw $e);
        $manager = new ModuleManager(
            SP_ROOT . '/docs/examples',
            $db,
            $this->tables(),
            new Settings($db, $this->tables()),
            $connections,
            $this->migrator($db),
            $hooks,
            new Engine(SP_ROOT . '/app/views'),
            new Translator(SP_ROOT . '/app/lang', $log),
            $log,
        );
        self::assertStringContainsString('playtime_players', (string) $manager->enable('playtime'), 'Refused without its table');

        $this->pluginTables(
            $plugin,
            ['playtime_players' => ['steam_id' => 'BIGINT', 'name' => 'VARCHAR(64)', 'minutes' => 'INTEGER', 'last_seen' => 'BIGINT']],
        );
        foreach ([[self::PLAYER, 'Ace', 90, 1000], ['76561198000000002', 'Bob', 200, 0]] as [$id, $name, $minutes, $seen]) {
            $plugin->insert('playtime_players', ['steam_id' => (int) $id, 'name' => $name, 'minutes' => $minutes, 'last_seen' => $seen]);
        }
        self::assertNull($manager->enable('playtime'));
        $container = new Container();
        $container->set(ModuleManager::class, static fn () => $manager);
        $router = new Router();
        $manager->boot($container, $router);
        self::assertSame([], $manager->failed());
        self::assertSame('/playtime', $router->url('playtime.index'));

        $players = $container->get(Players::class);
        self::assertSame(['Bob', 'Ace'], array_column($players->top(1), 'name'));
        self::assertSame([[], 1], [$players->top(2), $players->pages()]);
        self::assertSame(
            [true, false, false],
            [$players->isOnline(self::PLAYER, 1149), $players->isOnline(self::PLAYER, 1150), $players->isOnline('76561198000000003', 1000)],
        );
        self::assertSame([[self::PLAYER => 'Ace']], $hooks->collect('player.name', [self::PLAYER]));
        self::assertSame([[false], true], $hooks->ask('player.online', [self::PLAYER]));
        self::assertSame([true, false, 0], [$players->reset(self::PLAYER), $players->reset(self::PLAYER), $players->minutes(self::PLAYER)]);
    }
}
