<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Access\{GamePermissions, Role, RolePolicy, Roles};
use App\Core\Http\{HttpException, Request, Response};
use App\Core\Module\ModuleManager;
use App\Core\Support\{Log, SteamId};
use InvalidArgumentException;
use Throwable;

defined('SP_ROOT') || exit;

final class RolesController extends Controller
{
    /** Core's own keys; the modules' come from their manifests. */
    private const array PANEL = [
        'panel.settings' => 'General settings and connections',
        'panel.theme' => 'Theme editor',
        'panel.layout' => 'Layout: menu position and order, content width, page panels',
        'panel.content' => 'Content: home page texts and pictures, own pages, links',
        'panel.modules' => 'Enable and configure modules',
        'panel.roles' => 'Roles and auto-assignment',
        'panel.users' => 'Panel users: give roles, lock out',
        'panel.update' => 'Install new versions of the panel',
        'panel.audit' => 'Read the audit log',
    ];

    public function show(Request $request): Response
    {
        $roles = $this->roles()->all();
        $id = (int) $request->query('role');
        $role = $request->query('role') === 'new' ? null : ($roles[$id] ?? reset($roles) ?: null);

        return $this->view('admin/roles', [
            'roles' => $roles,
            'role' => $role,
            'editable' => RolePolicy::canEdit($this->user(), $role),
            'catalog' => $this->catalog(),
            'sources' => $this->sources(),
            'tester' => $this->tester($request->query('test')),
            'tested' => $request->query('test'),
        ]);
    }

    public function save(Request $request): Response
    {
        $id = $request->post('id') === '' ? null : (int) $request->post('id');
        $role = $id === null ? null : ($this->roles()->all()[$id] ?? throw HttpException::notFound('That role no longer exists.'));
        $panel = $this->texts($request->postArray('panel'));
        $game = $this->texts(preg_split('/[\s,]+/', $request->post('game')) ?: []);
        $weight = (int) $request->post('weight');
        $links = [];
        $values = $request->postArray('value');
        foreach ($request->postArray('source') as $i => $source) {
            if (is_string($source) && $source !== '') {
                $links[] = ['source' => $source, 'value' => is_string($values[$i] ?? null) ? trim($values[$i]) : ''];
            }
        }
        $back = $id === null ? 'new' : (string) $id;
        $refused = RolePolicy::refusal($this->user(), $role, $weight, $panel, $game, $links);
        if ($refused === null) {
            try {
                $saved = $this->roles()->save($id, $request->post('name'), $request->post('color'), $weight, $panel, $game, $links);
                $this->audit($request, $id === null ? 'panel.role.create' : 'panel.role.update', 'role', (string) $saved, [
                    'before' => $role === null ? null : self::describe($role),
                    'after' => self::describe($this->roles()->all()[$saved]),
                ]);

                return $this->back((string) $saved, 'Role saved. Automatic membership follows within ten minutes.');
            } catch (InvalidArgumentException $e) {
                $refused = $e->getMessage();
            }
        }

        return $this->back($back, $refused, 'danger');
    }

    public function delete(Request $request): Response
    {
        $role = $this->roles()->all()[(int) $request->post('id')] ?? throw HttpException::notFound('That role no longer exists.');
        if (!RolePolicy::canEdit($this->user(), $role)) {
            throw HttpException::forbidden('panel.roles');
        }
        try {
            $this->roles()->delete($role->id);
        } catch (InvalidArgumentException $e) {
            return $this->back((string) $role->id, $e->getMessage(), 'danger');
        }
        $this->audit($request, 'panel.role.delete', 'role', (string) $role->id, ['before' => self::describe($role)]);

        return $this->to('admin.roles', flash: "$role->name is deleted.");
    }

    private function back(string $role, string $flash, string $tone = 'success'): Response
    {
        return $this->to('admin.roles', flash: $flash, tone: $tone, query: ['role' => $role]);
    }

    /** @return array<string, mixed> */
    private static function describe(Role $role): array
    {
        return ['name' => $role->name, 'weight' => $role->weight, 'panel' => $role->panel, 'game' => $role->game, 'links' => $role->links];
    }

    /** @return array<string, array<string, string>> group => key => what it allows */
    private function catalog(): array
    {
        $catalog = ['Panel' => self::PANEL, 'Account' => ['profile.edit' => 'Choose a language and hide their own player page']];
        foreach ($this->c->get(ModuleManager::class)->runningManifests() as $manifest) {
            if ($manifest->permissions !== []) {
                $catalog[$manifest->name] = $manifest->permissions;
            }
        }

        return $catalog;
    }

    /** @return array<string, array{label: string, options: ?list<string>}> */
    private function sources(): array
    {
        $out = [];
        foreach ($this->roles()->sources() as $id => $source) {
            try {
                $options = $source->options === null ? null : ($source->options)();
            } catch (Throwable $e) {
                $this->c->get(Log::class)->error("role source $id", $e);
                $options = null; // the value can still be typed
            }
            $out[$id] = ['label' => $source->label, 'options' => $options];
        }

        return $out;
    }

    /** @return array{steamId: string, roles: list<Role>, game: list<string>, complete: bool}|null */
    private function tester(string $value): ?array
    {
        $steamId = SteamId::parse($value);
        if ($steamId === null) {
            return null;
        }
        [$ids, $complete] = $this->roles()->resolve($steamId, null);

        $roles = array_values(array_intersect_key($this->roles()->all(), array_flip($ids)));
        [$game, $isAllGame] = $this->c->get(GamePermissions::class)->of($steamId, $roles);

        return ['steamId' => $steamId, 'roles' => $roles, 'game' => $game, 'complete' => $complete && $isAllGame];
    }

    /**
     * @param array<array-key, mixed> $values
     * @return list<string>
     */
    private function texts(array $values): array
    {
        return array_values(array_unique(array_filter($values, static fn (mixed $v): bool => is_string($v) && $v !== '')));
    }

    private function roles(): Roles
    {
        return $this->c->get(Roles::class);
    }
}
