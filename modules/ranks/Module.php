<?php

declare(strict_types=1);

namespace Modules\Ranks;

use App\Core\Container;
use App\Core\Db\{ProbeResult, SchemaProbe};
use App\Core\Http\{Request, Router};
use App\Core\Module\{Figure, Health, Hooks, ModuleInterface, ModuleManager, Panel};
use App\Core\Support\Cache;
use App\Core\View\{Chrome, Engine, Raw};
use LogicException;

defined('SP_ROOT') || exit;

final class Module implements ModuleInterface
{
    private Container $c;

    public function register(Container $c): void
    {
        $this->c = $c;
        $c->set(Ladders::class, static fn (Container $c) => new Ladders($c->get(ModuleManager::class)->settings('ranks')));
    }

    public function routes(Router $r): void
    {
        $c = $this->c;
        $r->get('ranks.index', '/leaderboard', static fn (Request $q, array $p) => (new LeaderboardController($c))->show($q, Ladders::MAIN));
        $r->get('ranks.ladder', '/leaderboard/{ladder:[a-z0-9]+}', static fn (Request $q, array $p) => (new LeaderboardController($c))->show($q, $p['ladder']));
    }

    public function hooks(Hooks $h): void
    {
        $views = $this->c->get(Engine::class);

        $h->on('landing.widgets', fn () => new Panel('ranks.top', 'ranks.top', fn () => $views->partial('ranks::landing', [
            'board' => $this->main(),
            'rows' => $this->c->get(Cache::class)->remember(
                'ranks.landing',
                60,
                fn (): array => $this->main()->page($this->main()->current(), 'points', 1, 8),
            ),
        ]), Panel::WIDE), 20);

        $h->on('landing.figures', fn () => new Figure('ranks.players', 'ranks.figure', fn (): int => $this->c->get(Cache::class)->remember(
            'ranks.figure',
            300,
            fn (): int => $this->main()->total(Leaderboard::ALL_TIME),
        ), 'trophy-fill', 'gold'), 30);

        $h->on('profile.header', fn (string $id) => $this->badge($id), 10);
        $h->on('profile.overview', fn (string $id) => new Panel('ranks.rank', 'ranks.rank', fn () => $this->rank($id), Panel::FULL), 10);
        $h->on(
            'profile.overview',
            fn (string $id) => new Panel(
                'ranks.stats',
                'ranks.stats',
                fn () => $views->partial('ranks::stats', ['s' => $this->main()->player($id, Leaderboard::ALL_TIME)]),
                Panel::FULL,
            ),
            20,
        );
        $h->on(
            'profile.overview',
            fn (string $id) => new Panel(
                'ranks.seasons',
                'ranks.seasons',
                fn () => $views->partial('ranks::seasons', ['board' => $this->main(), 'rows' => $this->main()->seasons($id)]),
                Panel::WIDE,
            ),
            30,
        );
        $h->on('profile.overview', fn (string $id) => $this->main()->hasCombos() ? new Panel('ranks.combos', 'ranks.combos', fn () => $views->partial('ranks::combos', [
            'combos' => $this->main()->combos($id),
            'names' => $this->c->get(ModuleManager::class)->settings('ranks')->get('combos'),
        ]), Panel::NARROW) : null, 40);
        $h->on('profile.tabs', fn (string $id) => $this->main()->hasWeapons() ? new Panel('weapons', 'ranks.weapons', fn () => $views->partial('ranks::weapons', [
            'weapons' => $this->main()->weapons($id),
            'groups' => $this->main()->hitGroups($id),
        ])) : null, 20);

        $h->on('player.name', $this->names(...), 30);
        $h->on('player.search', fn (string $query) => $this->main()->search($query));
    }

    public function health(Health $h): void
    {
        $settings = $h->settings();
        $ladders = new Ladders($settings);
        foreach ($ladders->problems() as $problem) {
            $h->warn($problem);
        }
        foreach (array_diff_key($ladders->all(), [Ladders::MAIN => true]) as $ladder) {
            foreach (['ranks_players', 'ranks_players_history'] as $table) {
                $name = $ladder->table($table);
                // Only a warning: the main ladder works without this one.
                (new SchemaProbe())->table(
                    $settings->connectionNamed($ladder->connection),
                    $name,
                    ['steam_id', 'points', 'playtime', 'period'],
                ) === ProbeResult::Ready
                    ? $h->ok('ranks.health.table', ['table' => $name, 'ladder' => $ladder->name])
                    : $h->warn('ranks.health.notable', ['table' => $name, 'ladder' => $ladder->name]);
            }
        }
    }

    private function main(): Leaderboard
    {
        return $this->c->get(Ladders::class)->board(Ladders::MAIN) ?? throw new LogicException('The main ladder always exists.');
    }

    /**
     * @param list<string> $steamIds
     * @return array<array-key, string>
     */
    private function names(array $steamIds): array
    {
        return $this->main()->names($steamIds);
    }

    private function badge(string $steamId): ?Raw
    {
        $row = $this->main()->player($steamId, $this->main()->current());

        return $row === null ? null : $this->c->get(Engine::class)->partial(
            'ranks::rating',
            ['ladder' => $this->main()->ladder, 'points' => $row['points'], 'size' => 'sm'],
        );
    }

    /** The season's rank, one card a ladder; the panel guards each, so tables that are missing cost only their own card. */
    private function rank(string $steamId): Raw
    {
        $ladders = $this->c->get(Ladders::class);
        $cards = [];
        foreach (array_keys($ladders->all()) as $id) {
            $cards[] = $this->c->get(Chrome::class)->render(new Panel(
                "ranks.rank.$id",
                'ranks.rank',
                fn () => $this->card($ladders->board($id), $steamId, count($ladders->all()) > 1),
            ));
        }

        if ($ladders->prestige->levels !== []) {
            $cards[] = $this->c->get(Chrome::class)->render(new Panel('ranks.prestige', 'ranks.prestige', fn () => $this->c->get(Engine::class)->partial('ranks::prestige', [
                'prestige' => $ladders->prestige,
                'points' => (int) ($this->main()->player($steamId, Leaderboard::ALL_TIME)['points'] ?? 0),
            ])));
        }

        return $this->c->get(Engine::class)->partial('ranks::rank', ['cards' => $cards]);
    }

    private function card(?Leaderboard $board, string $steamId, bool $isNamed): Raw
    {
        $row = $board?->player($steamId, $board->current());

        return $this->c->get(Engine::class)->partial('ranks::card', ['board' => $board, 'isNamed' => $isNamed, 'r' => $board === null || $row === null ? null : [
            'points' => (int) $row['points'],
            'position' => $board->position((int) $row['points'], $board->current(), 'points'),
            'total' => $board->total($board->current()),
            'rating' => $board->ladder->isElo ? $board->ratings([$steamId])[$steamId] ?? null : null,
        ]]);
    }
}
