<?php

declare(strict_types=1);

namespace Modules\Shop;

use App\Core\Access\{GamePermissions, Presence};
use App\Core\Auth\Authenticator;
use App\Core\Container;
use App\Core\Http\{HttpException, Request, Router};
use App\Core\Module\{Credits, Health, Hooks, ModuleInterface, ModuleManager, Panel};
use App\Core\Settings;
use App\Core\Support\Log;
use App\Core\View\Engine;
use Throwable;

defined('SP_ROOT') || exit;

final class Module implements ModuleInterface
{
    /** Past this, reading a table without an index on SteamId is felt on every player's page. */
    private const int LARGE_LEDGER = 200_000;

    private const int SAMPLES = 5;

    private Container $c;

    public function register(Container $c): void
    {
        $this->c = $c;
        $c->set(Catalog::class, static fn (Container $c) => new Catalog($c->get(ModuleManager::class)->settings('shop')));
        $c->set(Look::class, static fn (Container $c) => new Look($c->get(Settings::class)));
        $c->set(Rules::class, static fn (Container $c) => new Rules($c->get(ModuleManager::class)->settings('shop')));
        $c->set(Inventory::class, static fn (Container $c) => new Inventory(new Cookies($c->get(ModuleManager::class)->settings('shop'))));
        $c->set(Ledger::class, static fn (Container $c) => new Ledger($c->get(ModuleManager::class)->settings('shop'), $c->get(Log::class)));
        $c->set(Shop::class, static fn (Container $c) => new Shop(
            $c->get(Catalog::class),
            $c->get(Rules::class),
            $c->get(Inventory::class),
            $c->has(Credits::class) ? $c->get(Credits::class) : throw new HttpException(503, 'The module that keeps the credits is not running.'),
            $c->get(Ledger::class),
            $c->get(Presence::class),
            // Only ever asked for whoever is signed in, so their roles are at hand.
            static fn (string $id): array => $c->get(GamePermissions::class)->of($id, $c->get(Authenticator::class)->user()->roles)[0],
        ));
    }

    public function routes(Router $r): void
    {
        $c = $this->c;
        $r->get('shop.index', '/shop', static fn (Request $q, array $p) => (new ShopController($c))->index($q));
        $r->get('shop.item', '/shop/item', static fn (Request $q, array $p) => (new ShopController($c))->item($q));
        $r->get('shop.inventory', '/shop/inventory', static fn (Request $q, array $p) => (new ShopController($c))->inventory(), 'shop.use');
        $r->get('shop.credits', '/shop/credits', static fn (Request $q, array $p) => (new ShopController($c))->credits(), 'shop.use');
        $r->post('shop.buy', '/shop/buy', static fn (Request $q, array $p) => (new ShopController($c))->buy($q), 'shop.use');
        $r->post('shop.sell', '/shop/sell', static fn (Request $q, array $p) => (new ShopController($c))->sell($q), 'shop.use');
        $r->post('shop.gift', '/shop/gift', static fn (Request $q, array $p) => (new ShopController($c))->gift($q), 'shop.use');

        $r->get('shop.ledger', '/admin/shop', static fn (Request $q, array $p) => (new StaffController($c))->ledger($q), 'shop.ledger.view');
        $r->post('shop.adjust', '/admin/shop/credits', static fn (Request $q, array $p) => (new StaffController($c))->adjust($q), 'shop.credits.manage');
        $r->post('shop.grant', '/admin/shop/items', static fn (Request $q, array $p) => (new StaffController($c))->item($q), 'shop.items.manage');
        $r->get('shop.catalog', '/admin/shop/catalog', static fn (Request $q, array $p) => (new StaffController($c))->catalog(), 'shop.catalog');
        $r->post('shop.look', '/admin/shop/look', static fn (Request $q, array $p) => (new StaffController($c))->saveLook($q), 'shop.catalog');
        $r->post('shop.picture', '/admin/shop/pictures', static fn (Request $q, array $p) => (new StaffController($c))->picture($q), 'shop.catalog');
        $r->post('shop.catalog.save', '/admin/shop/catalog', static fn (Request $q, array $p) => (new StaffController($c))->saveCatalog($q), 'shop.catalog');
    }

    public function hooks(Hooks $h): void
    {
        $c = $this->c;
        $views = $c->get(Engine::class);
        $h->on('landing.widgets', static function () use ($c, $views): ?Panel {
            $items = array_filter($c->get(Catalog::class)->items(), static fn (Item $i): bool => $i->isEnabled);

            return $items === [] ? null : new Panel('shop', 'shop.shop', static fn () => $views->partial('shop::landing', [
                'items' => array_slice($c->get(Catalog::class)->samples(), 0, self::SAMPLES),
                'count' => count($items),
                'categories' => count(array_unique(array_column($items, 'category'))),
                'rewards' => $c->get(Catalog::class)->rewards(),
                'look' => $c->get(Look::class),
            ]));
        }, 50);
        $h->on('profile.tabs', static fn (string $id): Panel => new Panel('inventory', 'shop.inventory', static fn () => $views->partial('shop::owned', [
            'owned' => $c->get(Inventory::class)->of($id),
            'items' => $c->get(Catalog::class)->items(),
            'look' => $c->get(Look::class),
            'none' => 'shop.nothing.player',
        ])), 35);
        $h->on('profile.tabs', static function (string $id) use ($c, $views): ?Panel {
            $user = $c->get(Authenticator::class)->user();
            $isStaff = $user->can('shop.ledger.view') || $user->can('shop.credits.manage') || $user->can('shop.items.manage');

            return $isStaff ? new Panel('shop', 'shop.shop', static fn () => $views->partial('shop::player', [
                'steamId' => $id,
                'credits' => $c->get(Shop::class)->credits($id),
                'rules' => $c->get(Rules::class),
                'owned' => $c->get(Inventory::class)->of($id),
                'items' => $c->get(Catalog::class)->items(),
                'entries' => $c->get(Ledger::class)->of($id),
                'isKept' => $c->get(Ledger::class)->isKept(),
                'wait' => $c->get(Presence::class)->reasonToWait($id),
            ])) : null;
        }, 80);
    }

    public function health(Health $h): void
    {
        $catalog = new Catalog($h->settings());
        $items = $catalog->items();
        $items === []
            ? $h->warn('The shop is empty. Paste the config of each ShopCore module under Admin -> Shop items.')
            : $h->ok(count($items) . ' items, ' . count(array_filter($items, static fn (Item $i): bool => $i->isForWeb())) . ' of them for sale on the website.');
        if ($h->settings()->get('ledger') !== true) {
            return;
        }
        try {
            $db = $h->settings()->connection('ledger');
            $rows = (int) $db->value("SELECT MAX({$db->quote('Id')}) FROM {$db->quote('shopcore_ledger')}");
            $rows > self::LARGE_LEDGER
                ? $h->warn("shopcore_ledger has about $rows rows. An index on (SteamId, TimestampUnixSeconds) keeps player pages fast.")
                : $h->ok('Table shopcore_ledger can be read.');
        } catch (Throwable) {
            $h->fail('Table shopcore_ledger cannot be read. Check the ledger connection, or turn the history off in the settings.');
        }
    }
}
