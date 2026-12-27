<?php

declare(strict_types=1);

namespace Modules\Admins;

use App\Controllers\Controller;
use App\Core\Auth\User;
use App\Core\Http\{HttpException, Request, Response};
use App\Core\Module\{ModuleManager, ModuleSettings};

defined('SP_ROOT') || exit;

final class PunishmentsController extends Controller
{
    public static function mayRead(ModuleSettings $settings, User $user): bool
    {
        return $settings->get('public') === true || $user->isStaff();
    }

    public function index(Request $request, string $list): Response
    {
        $punishments = $this->punishments();
        $filter = ['status' => $request->query('status'), 'kind' => $request->query('kind'), 'scope' => $request->query('scope'), 'q' => mb_substr($request->query('q'), 0, 64)];
        $page = max(1, min(100_000, (int) $request->query('page')));

        return $this->view('admins::index', $punishments->page($list, $filter, $page) + [
            'list' => $list,
            'filter' => array_filter($filter, static fn (string $v): bool => $v !== ''),
            'page' => $page,
            'servers' => $punishments->servers(),
        ]);
    }

    public function show(string $list, int $id): Response
    {
        $punishments = $this->punishments();

        return $this->view('admins::show', [
            'list' => $list,
            'p' => $punishments->find($list, $id) ?? throw HttpException::notFound('There is no such punishment.'),
            'servers' => $punishments->servers(),
        ]);
    }

    private function punishments(): Punishments
    {
        if (!self::mayRead($this->c->get(ModuleManager::class)->settings('admins'), $this->user())) {
            throw new HttpException(403, 'Only staff may see the punishments here.');
        }

        return $this->c->get(Punishments::class);
    }
}
