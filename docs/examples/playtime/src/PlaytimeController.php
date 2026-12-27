<?php

declare(strict_types=1);

namespace Modules\Playtime;

use App\Controllers\Controller;
use App\Core\Access\Presence;
use App\Core\Http\{HttpException, Request, Response};
use App\Core\Support\SteamId;

defined('SP_ROOT') || exit;

final class PlaytimeController extends Controller
{
    public const string MANAGE = 'playtime.manage';

    public function index(Request $request): Response
    {
        $players = $this->c->get(Players::class);
        $page = max(1, min(100_000, (int) $request->query('page')));

        return $this->view('playtime::index', ['players' => $players->top($page), 'page' => $page, 'pages' => $players->pages()]);
    }

    /** The router has checked the form's token by now. */
    public function reset(Request $request): Response
    {
        $this->user()->can(self::MANAGE) || throw HttpException::forbidden(self::MANAGE);
        $steamId = SteamId::parse($request->post('steamid')) ?? throw HttpException::notFound('That is not a SteamID.');
        // The plugin holds the minutes of whoever is playing in memory and would write them back.
        $wait = $this->c->get(Presence::class)->reasonToWait($steamId);
        if ($wait !== null) {
            return $this->to('player', ['steamid' => $steamId], $wait, 'danger');
        }
        if ($this->c->get(Players::class)->reset($steamId)) {
            $this->audit($request, 'playtime.reset', 'player', $steamId);
        }

        return $this->to('player', ['steamid' => $steamId], 'Their hours are back at zero.');
    }
}
