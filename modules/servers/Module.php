<?php

declare(strict_types=1);

namespace Modules\Servers;

use App\Core\Container;
use App\Core\Http\{Request, Router};
use App\Core\Module\{Health, Hooks, ModuleInterface, ModuleManager, Panel};
use App\Core\Query\A2S;
use App\Core\Support\Cache;
use App\Core\View\Engine;

defined('SP_ROOT') || exit;

final class Module implements ModuleInterface
{
    private Container $c;

    public function register(Container $c): void
    {
        $this->c = $c;
        $c->set(ServerList::class, static fn (Container $c) => new ServerList($c->get(ModuleManager::class)->settings('servers'), $c->get(A2S::class), $c->get(Cache::class)));
    }

    public function routes(Router $r): void
    {
        $c = $this->c;
        $r->get('servers.index', '/servers', static fn (Request $q, array $p) => (new ServersController($c))->index());
        $r->get('servers.show', '/servers/{guid}', static fn (Request $q, array $p) => (new ServersController($c))->show($p['guid']));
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
    }

    public function health(Health $h): void
    {
    }
}
