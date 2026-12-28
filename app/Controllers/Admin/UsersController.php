<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Access\{Role, RolePolicy, Roles};
use App\Core\Auth\{RememberMe, Users};
use App\Core\Http\{HttpException, Request, Response};
use App\Core\Support\{Duration, SteamId, Time};

defined('SP_ROOT') || exit;

/** Who has used the panel, roles given by hand, and locking someone out of it. */
final class UsersController extends Controller
{
    private const int PER_PAGE = 50;

    public function index(Request $request): Response
    {
        $search = mb_substr(trim($request->query('q')), 0, 64);
        $users = $this->users();
        $total = $users->count($search);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($pages, max(1, (int) $request->query('page', '1')));
        $rows = $users->page($search, self::PER_PAGE, ($page - 1) * self::PER_PAGE);

        return $this->view('admin/users', [
            'rows' => $rows,
            'given' => $users->roles(array_map(static fn (array $r): int => (int) $r['id'], $rows)),
            'roles' => $this->roles()->all(),
            'search' => $search,
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
        ]);
    }

    public function add(Request $request): Response
    {
        $steamId = SteamId::parse($request->post('steamid'));
        if ($steamId === null) {
            return $this->to('admin.users', flash: $this->phrase('error.notsteam'), tone: 'danger');
        }
        $id = $this->users()->add($steamId);
        $this->audit($request, 'panel.user.add', 'player', $steamId);

        return $this->to('admin.user', ['id' => (string) $id]);
    }

    public function show(int $id): Response
    {
        $row = $this->find($id);
        [$held, $isComplete] = $this->held($row);

        return $this->view('admin/user', [
            'row' => $row,
            'held' => $held,
            'isComplete' => $isComplete,
            'given' => $this->users()->roles([$id])[$id] ?? [],
            'roles' => $this->roles()->all(),
            'grantable' => array_filter($this->roles()->all(), fn (Role $r): bool => RolePolicy::grantRefusal($this->user(), $r) === null),
            'refusal' => RolePolicy::userRefusal($this->user(), (string) $row['steam_id'], $held, $isComplete),
            'devices' => count($this->c->get(RememberMe::class)->devices($id)),
        ]);
    }

    public function grant(Request $request, int $id): Response
    {
        $row = $this->find($id);
        $role = $this->role($request);
        $length = trim($request->post('length'));
        $ms = $length === '' ? 0 : Duration::parse($length);
        $refused = RolePolicy::grantRefusal($this->user(), $role) ?? ($ms === null ? 'users.no.length' : null);
        if ($refused !== null) {
            return $this->back($id, $refused, 'danger');
        }
        $until = $ms === 0 ? null : Time::now(intdiv((int) $ms, 1000));
        $before = $this->users()->roles([$id])[$id] ?? [];
        $this->users()->grant($id, $role->id, $this->user()->id, $until);
        $this->audit($request, 'panel.user.role.give', 'player', (string) $row['steam_id'], [
            'role' => $role->name,
            'before' => array_key_exists($role->id, $before) ? ['until' => $before[$role->id]] : null,
            'after' => ['until' => $until],
        ]);

        return $this->back($id, 'users.given');
    }

    public function revoke(Request $request, int $id): Response
    {
        $row = $this->find($id);
        $role = $this->role($request);
        $given = $this->users()->roles([$id])[$id] ?? [];
        // One may give up a role of their own.
        $isOwn = $this->user()->id === $id;
        $refused = $isOwn ? null : RolePolicy::userRefusal($this->user(), (string) $row['steam_id'], ...$this->held($row));
        if ($refused !== null) {
            return $this->back($id, $refused, 'danger');
        }
        $this->users()->revoke($id, $role->id);
        $this->audit($request, 'panel.user.role.take', 'player', (string) $row['steam_id'], [
            'role' => $role->name,
            'before' => array_key_exists($role->id, $given) ? ['until' => $given[$role->id]] : null,
        ]);

        return $this->back($id, 'users.taken');
    }

    public function lock(Request $request, int $id): Response
    {
        $row = $this->find($id);
        $isLocked = $request->post('lock') === '1';
        $refused = RolePolicy::userRefusal($this->user(), (string) $row['steam_id'], ...$this->held($row));
        if ($refused !== null) {
            return $this->back($id, $refused, 'danger');
        }
        $this->users()->lock($id, $isLocked);
        if ($isLocked) {
            $this->c->get(RememberMe::class)->forget($id);
        }
        $this->audit(
            $request,
            $isLocked ? 'panel.user.lock' : 'panel.user.unlock',
            'player',
            (string) $row['steam_id'],
            ['before' => ['locked' => (bool) $row['disabled']]],
        );

        return $this->back($id, $isLocked ? 'users.locked.done' : 'users.unlocked.done');
    }

    private function back(int $id, string $key, string $tone = 'success'): Response
    {
        return $this->to('admin.user', ['id' => (string) $id], $this->phrase($key), $tone);
    }

    /** @return array<string, mixed> */
    private function find(int $id): array
    {
        return $this->users()->find($id) ?? throw HttpException::notFound();
    }

    private function role(Request $request): Role
    {
        return $this->roles()->all()[(int) $request->post('role')] ?? throw HttpException::notFound('roles.gone');
    }

    /**
     * @param array<string, mixed> $row
     * @return array{list<Role>, bool} by rule and by hand, and whether every rule could be checked
     */
    private function held(array $row): array
    {
        [$ids, $isComplete] = $this->roles()->resolve((string) $row['steam_id'], (int) $row['id']);

        return [array_values(array_intersect_key($this->roles()->all(), array_flip($ids))), $isComplete];
    }

    private function users(): Users
    {
        return $this->c->get(Users::class);
    }

    private function roles(): Roles
    {
        return $this->c->get(Roles::class);
    }
}
