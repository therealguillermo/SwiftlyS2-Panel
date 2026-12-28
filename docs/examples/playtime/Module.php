<?php

declare(strict_types=1);

namespace Modules\Playtime;

use App\Core\Container;
use App\Core\Http\{Request, Router};
use App\Core\Module\{Health, Hooks, ModuleInterface, ModuleManager, Panel};
use App\Core\View\Engine;

defined('SP_ROOT') || exit;

/** What the panel asks a module for. docs/MODULES.md goes through it. */
final class Module implements ModuleInterface
{
    private Container $c;

    /** Services: built once, when something first asks for them. */
    public function register(Container $c): void
    {
        $this->c = $c;
        $c->set(Players::class, static fn (Container $c) => new Players($c->get(ModuleManager::class)->settings('playtime')));
    }

    /** Pages. A last argument names the permission that the page needs. */
    public function routes(Router $r): void
    {
        $c = $this->c;
        $r->get('playtime.index', '/playtime', static fn (Request $q, array $p) => (new PlaytimeController($c))->index($q));
        $r->post('playtime.reset', '/playtime/reset', static fn (Request $q, array $p) => (new PlaytimeController($c))->reset($q), PlaytimeController::MANAGE);
    }

    /** What it adds to pages that are not its own. Nothing here may query a database until the hook is asked. */
    public function hooks(Hooks $h): void
    {
        $c = $this->c;
        $players = static fn (): Players => $c->get(Players::class);

        $h->on('profile.overview', static fn (string $id): Panel => new Panel(
            'playtime.hours',
            'playtime.title',
            static fn () => $c->get(Engine::class)->partial('playtime::hours', ['steamId' => $id, 'minutes' => $players()->minutes($id)]),
            Panel::NARROW,
        ));
        $h->on('player.name', static fn (array $ids): array => $players()->names($ids));
        $h->on('player.online', static fn (string $id): bool => $players()->isOnline($id, time()));
    }

    /** The connection and the tables of module.json have been checked before this. */
    public function health(Health $h): void
    {
        $h->ok('playtime.health', ['count' => (new Players($h->settings()))->count()]);
    }
}
