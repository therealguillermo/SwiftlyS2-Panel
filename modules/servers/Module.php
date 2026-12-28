<?php

declare(strict_types=1);

namespace Modules\Servers;

use App\Core\Container;
use App\Core\Db\{ConnectionManager, PanelTables};
use App\Core\Http\{Request, Router};
use App\Core\Module\{Figure, GameServer, Health, Hooks, ModuleInterface, ModuleManager, Panel};
use App\Core\Query\A2S;
use App\Core\Settings;
use App\Core\Support\Cache;
use App\Core\View\Engine;

defined('SP_ROOT') || exit;

final class Module implements ModuleInterface
{
    private Container $c;

    public function register(Container $c): void
    {
        $this->c = $c;
        $c->set(ServerList::class, static fn (Container $c) => new ServerList($c->get(ModuleManager::class)->settings('servers'), $c->get(A2S::class), $c->get(Cache::class), $c->get(ServerMeta::class)));
        $c->set(ServerMeta::class, static fn (Container $c) => new ServerMeta($c->get(ConnectionManager::class)->panel(), $c->get(PanelTables::class), $c->get(Settings::class)));
    }

    public function routes(Router $r): void
    {
        $c = $this->c;
        $r->get('servers.index', '/servers', static fn (Request $q, array $p) => (new ServersController($c))->index());
        $r->get('servers.show', '/servers/{guid}', static fn (Request $q, array $p) => (new ServersController($c))->show($p['guid']));
        $r->get('servers.manage', '/admin/servers', static fn (Request $q, array $p) => (new StaffController($c))->show(), 'servers.manage');
        $r->post('servers.manage.save', '/admin/servers', static fn (Request $q, array $p) => (new StaffController($c))->save($q), 'servers.manage');
        $r->post('servers.picture', '/admin/servers/maps', static fn (Request $q, array $p) => (new StaffController($c))->picture($q), 'servers.manage');
    }

    public function hooks(Hooks $h): void
    {
        $c = $this->c;
        $h->on('landing.widgets', static fn () => new Panel(
            'servers',
            'servers.live',
            static fn () => $c->get(Engine::class)->partial('servers::landing', ['servers' => $c->get(ServerList::class)->all()]),
            Panel::NARROW,
        ), 10);
        $list = static fn (): ServerList => $c->get(ServerList::class);
        $h->on('game.servers', static fn (): array => array_map(static fn (Server $s): GameServer => $s->forOthers(), $list()->all()));
        $playing = static function () use ($list): int|array {
            [$players, $slots] = $list()->playing();

            return $slots === 0 ? $players : [$players, $slots];
        };
        foreach (['landing.figures', 'admin.figures'] as $figures) {
            $h->on($figures, static fn () => new Figure('servers.playing', 'servers.figure.playing', $playing, 'people-fill', 'success'), 10);
        }
        $h->on('landing.figures', static fn () => new Figure('servers.up', 'servers.figure.up', static fn (): array => [
            count(array_filter($list()->all(), static fn (Server $s): bool => $s->online)),
            count($list()->all()),
        ], 'hdd-stack-fill', 'info'), 20);
    }

    public function health(Health $h): void
    {
        if ($h->settings()->get('a2s') !== true) {
            return;
        }
        // While it is on, the answers that the pages use, so that this does not ask again.
        $list = isset($this->c) ? $this->c->get(ServerList::class) : new ServerList($h->settings(), new A2S(), new Cache(SP_ROOT . '/storage/cache'));
        [$answered, $up] = $list->answering();
        if ($up > 0) {
            $answered > 0
                ? $h->ok('servers.health.ok', ['count' => $answered, 'up' => $up])
                : $h->warn('servers.health.silent');
        }
    }
}
