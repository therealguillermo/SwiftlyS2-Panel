<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Db\{ConnectionManager, PanelTables};
use App\Core\Http\{HttpException, Request, Response, Router};
use App\Core\Module\Hooks;
use App\Core\Steam\SteamProfiles;
use App\Core\Support\{Log, RateLimit, SteamId};
use App\Core\View\Chrome;
use RuntimeException;

defined('SP_ROOT') || exit;

/** A player's page and the player search. Everything on them comes from modules (POC §6.3). */
final class PlayerController extends Controller
{
    public const string TABS = 'profile.tabs';
    public const string OVERVIEW = 'profile.overview';

    /** Within a minute; each asks every module's tables. */
    private const int SEARCHES = 60;

    public function show(Request $request, string $value): Response
    {
        $steamId = SteamId::parse($value) ?? throw HttpException::notFound('That is not a SteamID.');
        if ($steamId !== $value) {
            return Response::redirect($this->c->get(Router::class)->url('player', ['steamid' => $steamId]));
        }
        if ($this->isPrivate($steamId) && $this->user()->steamId !== $steamId && !$this->user()->isStaff()) {
            throw new HttpException(403, 'This player keeps their page private.');
        }
        $hooks = $this->c->get(Hooks::class);
        $chrome = $this->c->get(Chrome::class);
        $hooks->on(self::TABS, static fn (string $id) => $chrome->overview($id), 0);
        $tabs = $chrome->panels(self::TABS, $steamId);
        $tabs = array_column(array_column($tabs, 0), null, 'id');
        $open = $request->query('tab');

        return $this->view('pages/player', [
            'steamId' => $steamId,
            'name' => self::names($hooks, [$steamId])[$steamId] ?? $steamId,
            'badges' => $hooks->collect('profile.header', $steamId),
            'tabs' => $tabs,
            'open' => $tabs[$open] ?? (reset($tabs) ?: null),
        ]);
    }

    public function search(Request $request): Response
    {
        $query = trim($request->query('q'));
        $steamId = SteamId::parse($query) ?? $this->fromAddress($request, $query);
        if ($steamId !== null) {
            return Response::redirect($this->c->get(Router::class)->url('player', ['steamid' => $steamId]));
        }
        $found = [];
        $complete = true;
        if (mb_strlen($query) >= 2 && mb_strlen($query) <= 64) {
            $this->c->get(RateLimit::class)->check('search', $this->user()->steamId ?? $request->ip(), self::SEARCHES, 60);
            [$answers, $complete] = $this->c->get(Hooks::class)->ask('player.search', [$query]);
            foreach (array_merge(...array_filter($answers, is_array(...))) as [$id, $name]) {
                $found[$id] ??= $name;
            }
        }

        return $this->view('pages/players', ['query' => $query, 'found' => array_slice($found, 0, 50, true), 'complete' => $complete]);
    }

    /**
     * @param list<string> $steamIds
     * @return array<array-key, string> the names that a module knows
     */
    public static function names(Hooks $hooks, array $steamIds): array
    {
        $names = [];
        foreach ($steamIds === [] ? [] : $hooks->collect('player.name', $steamIds) as $known) {
            $names += is_array($known) ? array_filter($known, static fn (mixed $n): bool => is_string($n) && $n !== '') : [];
        }

        return $names;
    }

    /** steamcommunity.com/id/<name>, which only Steam can turn into a SteamID. */
    private function fromAddress(Request $request, string $query): ?string
    {
        $profiles = $this->c->get(SteamProfiles::class);
        if (!preg_match('#^(?:https?://)?(?:www\.)?steamcommunity\.com/id/([A-Za-z0-9_-]+)/?$#Di', $query, $m) || !$profiles->hasKey()) {
            return null;
        }
        $this->c->get(RateLimit::class)->check('search', $this->user()->steamId ?? $request->ip(), self::SEARCHES, 60);
        try {
            return $profiles->resolve($m[1]);
        } catch (RuntimeException $e) {
            $this->c->get(Log::class)->error('steam', $e);

            return null;
        }
    }

    private function isPrivate(string $steamId): bool
    {
        $db = $this->c->get(ConnectionManager::class)->panel();

        return (bool) $db->value(
            "SELECT profile_private FROM {$db->quote($this->c->get(PanelTables::class)->name('users'))} WHERE steam_id = :id",
            ['id' => (int) $steamId],
        );
    }
}
