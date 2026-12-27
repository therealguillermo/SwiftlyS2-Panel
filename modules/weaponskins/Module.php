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
        $c->set(Loadout::class, static fn (Container $c) => new Loadout($c->get(ModuleManager::class)->settings('weaponskins')));
        $c->set(ItemPermissions::class, static fn (Container $c) => ItemPermissions::of($c->get(ModuleManager::class)->settings('weaponskins')));
    }

    public function routes(Router $r): void
    {
        $c = $this->c;
        $use = 'weaponskins.use';
        $r->get('weaponskins.index', '/skins', static fn (Request $q, array $p) => (new SkinsController($c))->section($q, 'weapons'), $use);
        $r->get('weaponskins.section', '/skins/{section:weapons|knives|gloves|agents|music|graffiti|pins}', static fn (Request $q, array $p) => (new SkinsController($c))->section($q, $p['section']), $use);
        $r->get('weaponskins.item', '/skins/item/{def:\d+}', static fn (Request $q, array $p) => (new SkinsController($c))->item($q, (int) $p['def']), $use);
        $r->get('weaponskins.inspect', '/skins/item/{def:\d+}/{paint:\d+}', static fn (Request $q, array $p) => (new SkinsController($c))->inspect($q, (int) $p['def'], (int) $p['paint']), $use);
        $r->get('weaponskins.find', '/skins/find/{kind:stickers|charms|patches}', static fn (Request $q, array $p) => (new SkinsController($c))->find($q, $p['kind']), $use);
        $r->post('weaponskins.save', '/skins/item/{def:\d+}/{paint:\d+}', static fn (Request $q, array $p) => (new SkinsController($c))->save($q, (int) $p['def'], (int) $p['paint']), $use);
        $r->post('weaponskins.remove', '/skins/item/{def:\d+}/remove', static fn (Request $q, array $p) => (new SkinsController($c))->takeOff($q, (int) $p['def']), $use);
        $r->post('weaponskins.pick', '/skins/{section:agents|music|graffiti|pins}', static fn (Request $q, array $p) => (new SkinsController($c))->pick($q, $p['section']), $use);
        $r->post('weaponskins.patches', '/skins/patches', static fn (Request $q, array $p) => (new SkinsController($c))->patches($q), $use);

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
