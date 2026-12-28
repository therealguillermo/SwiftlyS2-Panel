<?php

declare(strict_types=1);

namespace Modules\Ranks;

use App\Controllers\Controller;
use App\Core\Http\{HttpException, Request, Response};
use App\Core\Support\Cache;

defined('SP_ROOT') || exit;

final class LeaderboardController extends Controller
{
    /** All time sums two tables whole, so visitors share one answer for a minute (POC §14). */
    private const int CACHE_SECONDS = 60;

    public function show(Request $request, string $id): Response
    {
        $ladders = $this->c->get(Ladders::class);
        $board = $ladders->board($id) ?? throw HttpException::notFound('ranks.no.board');
        $current = $board->current();
        $season = $request->query('season');
        $period = match (true) {
            $season === Leaderboard::ALL_TIME => Leaderboard::ALL_TIME,
            ctype_digit($season) && in_array((int) $season, $board->periods(), true) => (int) $season,
            $season === '' => $current,
            default => throw HttpException::notFound('ranks.no.season'),
        };
        $by = $request->query('by');
        $by = in_array($by, [...Leaderboard::SORTS, 'ranks'], true) ? $by : 'points';
        $key = "ranks.{$board->ladder->id}.$period";
        $cache = $this->c->get(Cache::class);
        $total = $cache->remember("$key.total", self::CACHE_SECONDS, static fn (): int => $board->total($period));
        $page = max(1, min((int) $request->query('page'), (int) ceil($total / Leaderboard::PER_PAGE)));
        $rows = $by === 'ranks' ? [] : $cache->remember(
            "$key.$by.$page",
            self::CACHE_SECONDS,
            static fn (): array => $board->page($period, $by, $page),
        );
        $steamId = $this->user()->steamId;
        $own = $steamId === null ? null : $board->player($steamId, $period);
        $sort = $by === 'ranks' ? 'points' : $by;

        return $this->view('ranks::index', [
            'ladders' => $ladders->all(),
            'board' => $board,
            'period' => $period,
            'by' => $by,
            'page' => $page,
            'total' => $total,
            'rows' => $rows,
            'ratings' => $board->ladder->isElo && $period === $current ? $board->ratings(array_map(strval(...), array_column($rows, 'steam_id'))) : [],
            'counts' => $by === 'ranks' ? $cache->remember(
                "$key.tiers",
                self::CACHE_SECONDS,
                static fn (): array => $board->distribution($period),
            ) : [],
            'own' => $own,
            'position' => $own === null ? 0 : $board->position((int) $own[$sort], $period, $sort),
        ]);
    }
}
