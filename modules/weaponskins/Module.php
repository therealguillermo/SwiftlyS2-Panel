<?php

declare(strict_types=1);

namespace Modules\WeaponSkins;

use App\Core\Auth\Authenticator;
use App\Core\Container;
use App\Core\Http\{Request, Router};
use App\Core\Module\{Health, Hooks, ModuleInterface, ModuleManager, Panel};
use App\Core\Support\Cache;
use App\Core\View\{Engine, Raw};

defined('SP_ROOT') || exit;

final class Module implements ModuleInterface
{
    private const string CATALOG = SP_ROOT . '/storage/cache/catalog';

    /** The landing page shows the rarest finish of each: AK-47, AWP, M4A1-S, Desert Eagle, Karambit. */
    private const array SHOWCASE = [7, 9, 60, 1, 507];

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
        $h->on(
            'landing.widgets',
            fn () => $this->c->get(Catalog::class)->isReady() ? new Panel('weaponskins.skins', 'weaponskins.changer', $this->showcase(...)) : null,
            40,
        );
        $h->on('profile.tabs', fn (string $id) => new Panel('loadout', 'weaponskins.loadout', fn () => $this->loadout($id)), 30);
    }

    public function health(Health $h): void
    {
        $permissions = ItemPermissions::of($h->settings());
        foreach ($permissions->problems as $problem) {
            $h->warn($problem);
        }
        if ($permissions->problems === []) {
            $h->ok('weaponskins.health.permissions');
        }
        (new Catalog(self::CATALOG))->isReady() ? $h->ok('weaponskins.health.catalog') : $h->warn('weaponskins.health.nocatalog');
    }

    private function showcase(): Raw
    {
        $catalog = $this->c->get(Catalog::class);
        $tiles = $this->c->get(Cache::class)->remember('weaponskins.showcase', 3600, static function () use ($catalog): array {
            $tiles = [];
            foreach (self::SHOWCASE as $def) {
                $finishes = $catalog->finishes($def);
                $tiles[] = ['item' => $catalog->item($def), 'finish' => reset($finishes) ?: null];
            }

            return array_values(array_filter($tiles, static fn (array $t): bool => $t['item'] !== null && $t['finish'] !== null));
        });

        return $this->c->get(Engine::class)->partial('weaponskins::landing', ['tiles' => $tiles]);
    }

    private function loadout(string $steamId): Raw
    {
        $catalog = $this->c->get(Catalog::class);
        $loadout = $this->c->get(Loadout::class);
        $teams = [];
        foreach ([Loadout::T, Loadout::CT] as $team) {
            [$skins, $knife, $gloves] = [$loadout->skins($steamId, $team), $loadout->knife($steamId, $team), $loadout->gloves($steamId, $team)];
            $worn = [];
            foreach ([...$catalog->items('knives'), ...$catalog->items('gloves'), ...$catalog->items('weapons')] as $item) {
                $isWorn = match (Catalog::type($item['id'])) {
                    'knives' => ($item['class'] ?? '') === $knife,
                    'gloves' => $item['id'] === $gloves,
                    default => isset($skins[$item['id']]),
                };
                if ($isWorn) {
                    $worn[] = ['item' => $item, 'skin' => $skins[$item['id']] ?? new Skin($item['id'])];
                }
            }
            $teams[$team] = ['worn' => $worn, 'agent' => $catalog->all('agents')[$loadout->agent($steamId, $team) ?? 0] ?? null];
        }

        return $this->c->get(Engine::class)->partial('weaponskins::loadout', [
            'catalog' => $catalog,
            'teams' => $teams,
            'extras' => array_filter([
                'music' => $catalog->all('music')[$loadout->music($steamId) ?? 0] ?? null,
                'pins' => $catalog->all('pins')[$loadout->pin($steamId) ?? 0] ?? null,
                'graffiti' => $catalog->all('graffiti')[$loadout->graffiti($steamId)[0] ?? 0] ?? null,
            ]),
            'isOwn' => $this->c->get(Authenticator::class)->user()->steamId === $steamId,
        ]);
    }
}
