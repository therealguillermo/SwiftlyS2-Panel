<?php

declare(strict_types=1);

namespace Modules\Economy;

use App\Core\Auth\Authenticator;
use App\Core\Container;
use App\Core\Http\{Request, Router};
use App\Core\Module\{Credits, Health, Hooks, ModuleInterface, ModuleManager, NavEntry, Panel};
use App\Core\View\Engine;

defined('SP_ROOT') || exit;

final class Module implements ModuleInterface
{
    private Container $c;

    public function register(Container $c): void
    {
        $this->c = $c;
        $c->set(Wallets::class, static fn (Container $c) => new Wallets($c->get(ModuleManager::class)->settings('economy')));
        $c->set(Credits::class, static fn (Container $c) => $c->get(Wallets::class));
    }

    public function routes(Router $r): void
    {
        $c = $this->c;
        $r->get('economy.index', '/wealth', static fn (Request $q, array $p) => (new WalletController($c))->index($q));
        $r->get('economy.wallet', '/wealth/{wallet:[^/]+}', static fn (Request $q, array $p) => (new WalletController($c))->index($q, $p['wallet']));
        $r->get('economy.manage', '/admin/economy', static fn (Request $q, array $p) => (new WalletController($c))->manage($q), WalletController::MANAGE);
        $r->post('economy.change', '/admin/economy', static fn (Request $q, array $p) => (new WalletController($c))->change($q), WalletController::MANAGE);
    }

    public function hooks(Hooks $h): void
    {
        $c = $this->c;
        $views = $c->get(Engine::class);
        $wallets = static fn (): Wallets => $c->get(Wallets::class);
        $isPublic = static fn (): bool => $c->get(ModuleManager::class)->settings('economy')->get('public') === true;

        $h->on(
            'nav.public',
            static fn () => $isPublic() ? new NavEntry(
                'economy.index',
                'economy.richest',
                $c->get(Router::class)->url('economy.index'),
                'coin',
            ) : null,
            50,
        );
        $h->on('profile.overview', static function (string $id) use ($c, $views, $wallets, $isPublic): ?Panel {
            $user = $c->get(Authenticator::class)->user();

            return $isPublic() || $user->steamId === $id || $user->can(WalletController::MANAGE)
                ? new Panel(
                    'economy.balances',
                    'economy.balances',
                    static fn () => $views->partial('economy::balances', ['balances' => $wallets()->of($id)]),
                    Panel::FULL,
                )
                : null;
        }, 30);
        $h->on('profile.tabs', static fn (string $id) => new Panel('economy', 'economy.balances', static fn () => $views->partial('economy::player', [
            'steamId' => $id,
            'kinds' => $wallets()->kinds(),
            'balances' => $wallets()->of($id),
        ]), permission: WalletController::MANAGE), 70);
    }

    public function health(Health $h): void
    {
        if ((new Wallets($h->settings()))->kinds() === []) {
            $h->warn('economy.no.wallets');
        }
    }
}
