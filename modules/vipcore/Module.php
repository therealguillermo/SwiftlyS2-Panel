<?php

declare(strict_types=1);

namespace Modules\Vipcore;

use App\Core\Access\RoleSource;
use App\Core\Container;
use App\Core\Http\{Request, Router};
use App\Core\I18n\Translator;
use App\Core\Module\{Health, Hooks, ModuleInterface, ModuleManager, NavEntry, Panel};
use App\Core\Support\Cache;
use App\Core\View\Engine;

defined('SP_ROOT') || exit;

final class Module implements ModuleInterface
{
    private Container $c;

    public function register(Container $c): void
    {
        $this->c = $c;
        $c->set(Groups::class, static fn (Container $c) => new Groups($c->get(ModuleManager::class)->settings('vipcore')));
        $c->set(Grants::class, static fn (Container $c) => new Grants($c->get(ModuleManager::class)->settings('vipcore'), $c->get(Groups::class)));
        $c->set(Tiers::class, static fn (Container $c) => new Tiers($c->get(Groups::class), $c->get(Grants::class), $c->get(Cache::class), $c->get(Translator::class)));
    }

    public function routes(Router $r): void
    {
        $c = $this->c;
        $r->get('vipcore.index', '/vip', static fn (Request $q, array $p) => (new VipController($c))->index());
        $r->get('vipcore.manage', '/admin/vip', static fn (Request $q, array $p) => (new VipController($c))->manage($q), 'vipcore.manage');
        $r->post('vipcore.give', '/admin/vip', static fn (Request $q, array $p) => (new VipController($c))->give($q), 'vipcore.manage');
        $r->post('vipcore.remove', '/admin/vip/remove', static fn (Request $q, array $p) => (new VipController($c))->remove($q), 'vipcore.manage');
    }

    public function hooks(Hooks $h): void
    {
        $c = $this->c;
        $views = $c->get(Engine::class);
        $grants = static fn (): Grants => $c->get(Grants::class);
        $hasTiers = static fn (): bool => $c->get(Groups::class)->all() !== [];

        $h->on(
            'nav.public',
            static fn () => $hasTiers() ? new NavEntry('vipcore.index', 'vipcore.vip', $c->get(Router::class)->url('vipcore.index'), 'gem') : null,
            60,
        );
        $h->on(
            'landing.widgets',
            static fn () => $hasTiers() ? new Panel(
                'vipcore.tiers',
                'vipcore.tiers',
                static fn () => $views->partial('vipcore::tiers', ['tiers' => $c->get(Tiers::class)->all(), 'isShort' => true]),
                Panel::FULL,
            ) : null,
            70,
        );

        $h->on('profile.header', static function (string $id) use ($c, $views, $grants) {
            $best = $grants()->counting($id)[0] ?? null;

            return $best === null ? null : $views->partial(
                'vipcore::badge',
                ['grant' => $best, 'tone' => $c->get(Groups::class)->tone($best->group)],
            );
        }, 20);
        $h->on('profile.tabs', static fn (string $id) => new Panel('vip', 'vipcore.vip', static fn () => $views->partial('vipcore::player', [
            'steamId' => $id,
            'rows' => $grants()->of($id),
            'groups' => $c->get(Groups::class),
            'servers' => $grants()->servers(),
        ]), permission: 'vipcore.manage'), 60);

        $h->on('role.sources', static fn () => new RoleSource(
            'vipcore.group',
            'vipcore.source',
            static fn (string $id) => array_column($grants()->counting($id), 'group'),
            static fn () => array_column($c->get(Groups::class)->all(), 'name'),
        ));
        // VIP_Flags: only the group in force gives its permissions.
        $h->on('game.permissions', static function (string $id) use ($c, $grants): array {
            $best = $grants()->counting($id)[0] ?? null;

            return $best === null ? [] : $c->get(Groups::class)->all()[Groups::fold($best->group)]['permissions'] ?? [];
        });
    }

    public function health(Health $h): void
    {
        $groups = (new Groups($h->settings()))->all();
        $groups === []
            ? $h->warn('vipcore.health.nogroups')
            : $h->ok('vipcore.health.groups', ['count' => count($groups), 'groups' => array_values(array_column($groups, 'name'))]);
    }
}
