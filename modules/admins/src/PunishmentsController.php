<?php

declare(strict_types=1);

namespace Modules\Admins;

use App\Controllers\Controller;
use App\Core\Auth\User;
use App\Core\Http\{HttpException, Request, Response};
use App\Core\I18n\{Phrase, Refusal};
use App\Core\Module\{ModuleManager, ModuleSettings};
use App\Core\Support\Duration;
use InvalidArgumentException;

defined('SP_ROOT') || exit;

final class PunishmentsController extends Controller
{
    /** The form's word for every server; a GUID cannot be it. */
    public const string GLOBAL = '*';

    public static function mayRead(ModuleSettings $settings, User $user): bool
    {
        return $settings->get('public') === true || $user->isStaff();
    }

    public function index(Request $request, string $list): Response
    {
        $punishments = $this->punishments();
        $filter = [
            'status' => $request->query('status'),
            'kind' => $request->query('kind'),
            'scope' => $request->query('scope'),
            'q' => mb_substr($request->query('q'), 0, 64),
        ];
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
            'p' => $punishments->find($list, $id) ?? throw HttpException::notFound('admins.no.punishment'),
            'servers' => $punishments->servers(),
        ]);
    }

    /** @param array<string, string> $entered what was sent and refused */
    public function form(Request $request, string $list, array $entered = [], ?Phrase $refused = null): Response
    {
        $punishments = $this->punishments();

        return $this->view('admins::give', [
            'list' => $list,
            'entered' => $entered + [
                'target' => $request->query('player'),
                'kind' => $list === 'bans' ? 'ban' : 'gag',
                'length' => '',
                'reason' => '',
                'server' => '',
            ],
            'refused' => $refused,
            'reasons' => array_values(array_filter((array) $this->settings()->get($list === 'bans' ? 'banReasons' : 'commsReasons'), is_string(...))),
            'servers' => $punishments->servers(),
            'mayGlobal' => $this->user()->can("admins.$list.create.global"),
        ], $refused === null ? 200 : 422);
    }

    public function give(Request $request, string $list): Response
    {
        $user = $this->mayAct($list, 'create');
        $entered = [
            'target' => $request->post('target'),
            'kind' => $list === 'bans' ? 'ban' : $request->post('kind'),
            'length' => $request->post('length'),
            'reason' => $request->post('reason'),
            'server' => $request->post('server'),
        ];
        $isGlobal = $entered['server'] === self::GLOBAL;
        if ($isGlobal) {
            $this->mayAct($list, 'create.global');
        }
        if ($list === 'comms' && !in_array($entered['kind'], Punishments::KINDS, true)) {
            throw HttpException::notFound('admins.no.punishment');
        }
        try {
            $length = Duration::parse($entered['length']) ?? throw new Refusal('admins.no.length');
            $p = $this->c->get(Penalties::class)->give(
                $entered['kind'],
                $entered['target'],
                $length,
                $entered['reason'],
                $isGlobal ? null : $entered['server'],
                ['id' => (string) $user->steamId, 'name' => $user->name],
                $user->can('*'),
            );
        } catch (InvalidArgumentException $e) {
            return $this->form($request, $list, $entered, Phrase::of($e));
        }
        $this->audit(
            $request,
            "admins.$list.create",
            'player',
            $p->hasPlayer() ? $p->steamId : $p->ip,
            [
                'punishment' => $p->number(),
                'kind' => $p->kind,
                'length' => $p->length,
                'reason' => $p->reason,
                'server' => $isGlobal ? '*' : $p->server,
            ],
        );

        return $this->to($p->route(), ['id' => (string) $p->ids[0]], 'admins.give.saved');
    }

    public function lift(Request $request, string $list, int $id): Response
    {
        $p = $this->mayChange($list, $id, 'lift');

        return $this->done(
            $request,
            $p,
            "admins.$list.lift",
            $this->c->get(Penalties::class)->lift($p),
            $p->kind === 'ban' ? 'admins.lifted.ban' : 'admins.lifted',
        );
    }

    public function length(Request $request, string $list, int $id): Response
    {
        $p = $this->mayChange($list, $id, 'create');
        $length = Duration::parse($request->post('length'));
        if ($length === null) {
            return $this->to($p->route(), ['id' => (string) $id], 'admins.no.length', 'danger');
        }

        return $this->done(
            $request,
            $p,
            "admins.$list.length",
            $this->c->get(Penalties::class)->changeLength($p, $length),
            'admins.change.saved',
            ['length' => ['before' => $p->length, 'after' => $length]],
        );
    }

    /** @param array<string, mixed> $details */
    private function done(Request $request, Punishment $p, string $action, bool $isChanged, string $flash, array $details = []): Response
    {
        if ($isChanged) {
            $this->audit(
                $request,
                $action,
                'player',
                $p->hasPlayer() ? $p->steamId : $p->ip,
                ['punishment' => $p->number(), 'kind' => $p->kind] + $details,
            );
        }

        return $this->to($p->route(), ['id' => (string) $p->ids[0]], $isChanged ? $flash : 'admins.no.ended', $isChanged ? 'success' : 'danger');
    }

    private function mayAct(string $list, string $action): User
    {
        return $this->user()->can("admins.$list.$action") ? $this->user() : throw HttpException::forbidden("admins.$list.$action");
    }

    /** One for every server is only for those who may give such a one: in the game, too, it takes a permission of its own. */
    private function mayChange(string $list, int $id, string $action): Punishment
    {
        $this->mayAct($list, $action);
        $p = $this->punishments()->find($list, $id) ?? throw HttpException::notFound('admins.no.punishment');
        if ($p->global) {
            $this->mayAct($list, 'create.global');
        }

        return $p;
    }

    private function settings(): ModuleSettings
    {
        return $this->c->get(ModuleManager::class)->settings('admins');
    }

    private function punishments(): Punishments
    {
        if (!self::mayRead($this->settings(), $this->user())) {
            throw new HttpException(403, 'admins.no.staffonly');
        }

        return $this->c->get(Punishments::class);
    }
}
