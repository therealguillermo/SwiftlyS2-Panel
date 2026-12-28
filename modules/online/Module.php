<?php

declare(strict_types=1);

namespace Modules\Online;

use App\Core\Container;
use App\Core\Http\Router;
use App\Core\Module\{Health, Hooks, ModuleInterface, ModuleManager};
use App\Core\Query\A2S;
use App\Core\Support\Cache;

defined('SP_ROOT') || exit;

/** No pages: it only answers player.online. */
final class Module implements ModuleInterface
{
    private Container $c;

    public function register(Container $c): void
    {
        $this->c = $c;
        $c->set(EmptyServers::class, static fn (Container $c) => new EmptyServers($c->get(ModuleManager::class)->settings('online'), $c->get(A2S::class), $c->get(Cache::class)));
    }

    public function routes(Router $r): void
    {
    }

    public function hooks(Hooks $h): void
    {
        $c = $this->c;
        // A count says that nobody plays, never who does: that stays unknown.
        $h->on('player.online', static fn (string $id): ?bool => $c->get(EmptyServers::class)->areEmpty(time()) ? false : null);
    }

    public function health(Health $h): void
    {
        [$servers, $wrong] = EmptyServers::read($h->settings()->get('servers'));
        if ($wrong !== []) {
            $h->warn('online.health.wrong', ['addresses' => array_values($wrong)]);
        }
        if ($servers === []) {
            $h->warn('online.health.none');

            return;
        }
        $silent = array_diff($servers, array_keys((new A2S())->info($servers)));
        $silent === []
            ? $h->ok('online.health.ok', ['count' => count($servers)])
            : $h->warn('online.health.silent', ['addresses' => array_values($silent)]);
    }
}
