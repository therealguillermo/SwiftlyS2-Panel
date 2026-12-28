<?php

declare(strict_types=1);

namespace Modules\Vipcore;

use App\Controllers\{Controller, PlayerController};
use App\Core\Access\{RolePolicy, Roles};
use App\Core\Http\{HttpException, Request, Response};
use App\Core\I18n\{Phrase, Refusal};
use App\Core\Module\Hooks;
use App\Core\Support\{Duration, SteamId};
use InvalidArgumentException;

defined('SP_ROOT') || exit;

final class VipController extends Controller
{
    private const string MANAGE = 'vipcore.manage';

    /** What the groups give, for everyone. */
    public function index(): Response
    {
        return $this->view('vipcore::index', ['tiers' => $this->c->get(Tiers::class)->all()]);
    }

    public function manage(Request $request): Response
    {
        $this->require();
        $filter = ['q' => mb_substr($request->query('q'), 0, 64), 'group' => $request->query('group')];
        $page = max(1, min(100_000, (int) $request->query('page')));
        $found = $this->grants()->page($filter, $page);

        return $this->view('vipcore::manage', $found + [
            'filter' => array_filter($filter, static fn (string $v): bool => $v !== ''),
            'page' => $page,
            'names' => PlayerController::names($this->c->get(Hooks::class), array_values(array_unique(array_column($found['rows'], 'steamId')))),
            'groups' => $this->c->get(Groups::class),
            'servers' => $this->grants()->servers(),
        ]);
    }

    public function give(Request $request): Response
    {
        $this->require();
        $steamId = SteamId::parse($request->post('steamid'));
        if ($steamId === null) {
            return $this->back($request, null, 'error.notsteam', 'danger');
        }
        $length = Duration::parse($request->post('length'));
        if ($length === null) {
            return $this->back($request, $steamId, 'vipcore.no.length', 'danger');
        }
        $group = $request->post('group');
        $refused = RolePolicy::rulesRefusal($this->user(), $this->c->get(Roles::class)->all(), ['vipcore.group' => [trim($group)]]);
        if ($refused !== null) {
            return $this->back($request, $steamId, $refused, 'danger');
        }
        $server = $request->post('server');
        try {
            ctype_digit($server) || throw new Refusal('vipcore.no.where');
            $name = PlayerController::names($this->c->get(Hooks::class), [$steamId])[$steamId] ?? '';
            $grant = $this->grants()->give($steamId, $name, $group, (int) $server, intdiv($length, 1000));
        } catch (InvalidArgumentException $e) {
            return $this->back($request, $steamId, Phrase::of($e), 'danger');
        }
        $this->audit(
            $request,
            'vipcore.grant',
            'player',
            $steamId,
            ['group' => $grant->group, 'server' => $grant->server, 'length' => $length, 'expires' => $grant->expires],
        );

        return $this->back(
            $request,
            $steamId,
            new Phrase(
                $grant->expires === 0 ? 'vipcore.given.forever' : 'vipcore.given',
                ['group' => $grant->group, 'span' => Duration::compact($grant->left())],
            ),
        );
    }

    public function remove(Request $request): Response
    {
        $this->require();
        $steamId = SteamId::parse($request->post('steamid')) ?? throw HttpException::notFound('error.notsteam');
        [$group, $server] = [$request->post('group'), (int) $request->post('server')];
        $had = $this->grants()->remove($steamId, $group, $server);
        if ($had === []) {
            return $this->back($request, $steamId, 'vipcore.no.held', 'danger');
        }
        $this->audit(
            $request,
            'vipcore.remove',
            'player',
            $steamId,
            [
                'group' => $group,
                'server' => $server,
                'before' => array_map(static fn (Grant $g): array => ['expires' => $g->expires, 'granted' => $g->granted], $had),
            ],
        );

        return $this->back($request, $steamId, new Phrase('vipcore.removed', ['group' => $group]));
    }

    /** To the player's page when the form was there. */
    private function back(Request $request, ?string $steamId, string|Phrase $flash, string $tone = 'success'): Response
    {
        return $steamId !== null && $request->post('from') === 'player'
            ? $this->to('player', ['steamid' => $steamId], $flash, $tone, ['tab' => 'vip'])
            : $this->to('vipcore.manage', flash: $flash, tone: $tone);
    }

    private function require(): void
    {
        $this->user()->can(self::MANAGE) || throw HttpException::forbidden(self::MANAGE);
    }

    private function grants(): Grants
    {
        return $this->c->get(Grants::class);
    }
}
