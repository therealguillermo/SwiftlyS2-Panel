<?php

declare(strict_types=1);

namespace Modules\WeaponSkins;

use App\Core\Container;
use App\Core\Http\{Request, Router};
use App\Core\Module\{Health, Hooks, ModuleInterface, ModuleManager};

defined('SP_ROOT') || exit;

final class Module implements ModuleInterface
{
    private const string CATALOG = SP_ROOT . '/storage/cache/catalog';

    private Container $c;

    public function register(Container $c): void
    {
        $this->c = $c;
        $c->set(Catalog::class, static fn () => new Catalog(self::CATALOG));
        $c->set(ItemPermissions::class, static fn (Container $c) => ItemPermissions::of($c->get(ModuleManager::class)->settings('weaponskins')));
    }

    public function routes(Router $r): void
    {
        $c = $this->c;
        $r->get('weaponskins.catalog', '/admin/skins', static fn (Request $q, array $p) => (new CatalogController($c))->show(), 'weaponskins.catalog');
        $r->post('weaponskins.catalog.update', '/admin/skins', static fn (Request $q, array $p) => (new CatalogController($c))->update($q), 'weaponskins.catalog');
    }

    public function hooks(Hooks $h): void
    {
    }

    public function health(Health $h): void
    {
        $permissions = ItemPermissions::of($h->settings());
        array_map($h->warn(...), $permissions->problems);
        if ($permissions->problems === []) {
            $h->ok('The item permissions are understood.');
        }
        (new Catalog(self::CATALOG))->isReady() ? $h->ok('The item catalog is there.') : $h->warn('There is no item catalog yet. Download it under Admin -> Skins once the module is on.');
    }
}
