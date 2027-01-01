<?php

declare(strict_types=1);

namespace Modules\Admins;

use App\Core\Access\{GamePermissions, RoleSource, Roles};
use App\Core\Auth\Authenticator;
use App\Core\Container;
use App\Core\Http\{Request, Router};
use App\Core\Module\{Figure, Health, Hooks, ModuleInterface, ModuleManager, NavEntry, Panel};
use App\Core\Support\{Lock, Time};
use App\Core\View\{Engine, Raw};

defined('SP_ROOT') || exit;

final class Module implements ModuleInterface
{
    private Container $c;

    public function register(Container $c): void
    {
        $this->c = $c;
        $c->set(Punishments::class, static fn (Container $c) => new Punishments($c->get(ModuleManager::class)->settings('admins')));
        $c->set(Sessions::class, static fn (Container $c) => new Sessions($c->get(ModuleManager::class)->settings('admins')));
        $c->set(Penalties::class, static fn (Container $c) => new Penalties($c->get(ModuleManager::class)->settings('admins'), $c->get(AdminAccess::class), $c->get(Sessions::class), $c->get(Punishments::class), $c->get(Lock::class)));
        $c->set(AccessPolicy::class, static fn (Container $c) => new AccessPolicy($c->get(AdminAccess::class), $c->get(Roles::class), $c->get(GamePermissions::class)));
        $c->set(AdminEditor::class, static fn (Container $c) => new AdminEditor($c->get(ModuleManager::class)->settings('admins'), $c->get(AdminAccess::class), $c->get(Punishments::class), $c->get(AccessPolicy::class), $c->get(Lock::class)));
        $c->set(AdminAccess::class, static fn (Container $c) => new AdminAccess($c->get(ModuleManager::class)->settings('admins')));
    }

    public function routes(Router $r): void
    {
        $c = $this->c;
        foreach (['bans', 'comms'] as $list) {
            $r->get("admins.$list", "/$list", static fn (Request $q, array $p) => (new PunishmentsController($c))->index($q, $list));
            $r->get("admins.$list.show", "/$list/{id:\d+}", static fn (Request $q, array $p) => (new PunishmentsController($c))->show($list, (int) $p['id']));
            $r->get("admins.$list.give", "/$list/new", static fn (Request $q, array $p) => (new PunishmentsController($c))->form($q, $list), "admins.$list.create");
            $r->post("admins.$list.store", "/$list/new", static fn (Request $q, array $p) => (new PunishmentsController($c))->give($q, $list), "admins.$list.create");
            $r->post("admins.$list.lift", "/$list/{id:\d+}/lift", static fn (Request $q, array $p) => (new PunishmentsController($c))->lift($q, $list, (int) $p['id']), "admins.$list.lift");
            $r->post("admins.$list.length", "/$list/{id:\d+}/length", static fn (Request $q, array $p) => (new PunishmentsController($c))->length($q, $list, (int) $p['id']), "admins.$list.create");
        }
        $r->get('admins.list', '/admin/admins', static fn (Request $q, array $p) => (new AdminsController($c))->admins(), 'admins.admins.manage');
        $r->get('admins.groups', '/admin/groups', static fn (Request $q, array $p) => (new AdminsController($c))->groups(), 'admins.admins.manage');
        $r->get('admins.exclusions', '/admin/exclusions', static fn (Request $q, array $p) => (new AdminsController($c))->exclusions(), 'admins.admins.manage');
        $r->post('admins.exclusions.add', '/admin/exclusions', static fn (Request $q, array $p) => (new AdminsController($c))->exclude($q), 'admins.exclusions.manage');
        $r->post('admins.exclusions.remove', '/admin/exclusions/remove', static fn (Request $q, array $p) => (new AdminsController($c))->removeExclusion($q), 'admins.exclusions.manage');
        foreach (['admin' => ['admins', 'steamid', '\d+'], 'group' => ['groups', 'name', '.+']] as $type => [$path, $key, $pattern]) {
            $r->get("admins.$type.new", "/admin/$path/new", static fn (Request $q, array $p) => (new AdminsController($c))->form($type, null), 'admins.admins.manage');
            $r->post("admins.$type.create", "/admin/$path/new", static fn (Request $q, array $p) => (new AdminsController($c))->save($q, $type, null), 'admins.admins.manage');
            $r->get("admins.$type.edit", "/admin/$path/edit/{{$key}:$pattern}", static fn (Request $q, array $p) => (new AdminsController($c))->form($type, $p[$key]), 'admins.admins.manage');
            $r->post("admins.$type.save", "/admin/$path/edit/{{$key}:$pattern}", static fn (Request $q, array $p) => (new AdminsController($c))->save($q, $type, $p[$key]), 'admins.admins.manage');
            $r->post("admins.$type.delete", "/admin/$path/delete/{{$key}:$pattern}", static fn (Request $q, array $p) => (new AdminsController($c))->delete($q, $type, $p[$key]), 'admins.admins.manage');
        }
    }

    public function hooks(Hooks $h): void
    {
        $c = $this->c;
        $views = $c->get(Engine::class);

        $h->on(
            'nav.public',
            fn () => $this->mayRead() ? new NavEntry(
                'admins.bans',
                'admins.punishments',
                $c->get(Router::class)->url('admins.bans'),
                'hammer',
            ) : null,
            30,
        );
        $h->on('landing.widgets', fn () => $this->mayRead() ? new Panel('admins.recent', 'admins.recent', static fn () => $views->partial('admins::landing', [
            'rows' => $c->get(Punishments::class)->recent(7),
        ]), Panel::NARROW) : null, 30);

        foreach (['landing.figures' => 40, 'admin.figures' => 20] as $figures => $weight) {
            $h->on(
                $figures,
                fn () => $this->mayRead() ? new Figure(
                    'admins.bans',
                    'admins.figure.bans',
                    static fn (): int => $c->get(Punishments::class)->activeBans(),
                    'hammer',
                    'danger',
                ) : null,
                $weight,
            );
        }
        $h->on(
            'admin.figures',
            fn () => $this->mayRead() ? new Figure(
                'admins.day',
                'admins.figure.day',
                static fn (): int => $c->get(Punishments::class)->givenSince(Time::nowMs() - 86_400_000),
                'lightning-charge-fill',
                'caution',
            ) : null,
            30,
        );

        $h->on('profile.header', fn (string $id) => $this->badges($id));
        $h->on('profile.tabs', fn (string $id) => $this->mayRead() ? new Panel('punishments', 'admins.punishments', static fn () => $views->partial('admins::player', [
            'rows' => $c->get(Punishments::class)->ofPlayer($id),
            'servers' => $c->get(Punishments::class)->servers(),
            'steamId' => $id,
        ])) : null, 40);
        $h->on('profile.tabs', static fn (string $id) => new Panel('sessions', 'admins.sessions', static fn () => $views->partial('admins::sessions', [
            'rows' => $c->get(Sessions::class)->ofPlayer($id),
            'servers' => $c->get(Punishments::class)->servers(),
        ]), permission: 'admins.sessions.view'), 50);

        $h->on('player.name', $this->names(...), 20);
        $h->on('player.search', static fn (string $query) => $c->get(Sessions::class)->search($query));
        $h->on('player.online', static fn (string $id) => $c->get(Sessions::class)->isOnline($id, Sessions::SAVING_MS));

        $access = static fn (): AdminAccess => $c->get(AdminAccess::class);
        $h->on('game.permissions', static fn (string $id) => $access()->permissions($id));
        $h->on(
            'role.sources',
            static fn () => new RoleSource(
                'admins.group',
                'admins.source.group',
                static fn (string $id) => $access()->groupNames($id),
                static fn () => array_column($access()->groups(), 'name'),
            ),
        );
        $h->on(
            'role.sources',
            static fn () => new RoleSource('admins.permission', 'admins.source.permission', static fn (string $id) => $access()->permissions($id)),
        );
    }

    public function health(Health $h): void
    {
    }

    /**
     * @param list<string> $steamIds
     * @return array<array-key, string>
     */
    private function names(array $steamIds): array
    {
        return $this->c->get(Sessions::class)->names($steamIds);
    }

    private function mayRead(): bool
    {
        return PunishmentsController::mayRead($this->c->get(ModuleManager::class)->settings('admins'), $this->c->get(Authenticator::class)->user());
    }

    private function badges(string $steamId): Raw
    {
        $showStaff = $this->c->get(ModuleManager::class)->settings('admins')->get('showStaff') === true;

        return $this->c->get(Engine::class)->partial('admins::badges', [
            'online' => $this->c->get(Sessions::class)->isOnline($steamId),
            'staff' => $showStaff && $this->c->get(AdminAccess::class)->isAdmin($steamId),
            'active' => $this->mayRead() ? $this->c->get(Punishments::class)->activeKinds($steamId) : [],
        ]);
    }
}
