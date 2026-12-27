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
            $h->warn('Not an address with a port, such as "203.0.113.5:27015": ' . implode(', ', $wrong) . '. Until that is corrected, players count as playing.');
        }
        if ($servers === []) {
            $h->warn('List every game server in the settings. Until then this module does nothing.');

            return;
        }
        $silent = array_diff($servers, array_keys((new A2S())->info($servers)));
        $silent === []
            ? $h->ok(count($servers) . ' servers answer.')
            : $h->warn('No answer from ' . implode(', ', $silent) . '. The server may be down, or the web host may block outgoing UDP. Until all answer, players count as playing.');
    }
}
