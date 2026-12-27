<?php

declare(strict_types=1);

namespace Modules\Ranks;

use App\Core\Container;
use App\Core\Db\{ProbeResult, SchemaProbe};
use App\Core\Http\{Request, Router};
use App\Core\Module\{Health, Hooks, ModuleInterface, ModuleManager, Panel};
use App\Core\Support\Cache;
use App\Core\View\Engine;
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
            'rows' => $this->c->get(Cache::class)->remember('ranks.landing', 60, fn (): array => $this->main()->page($this->main()->current(), 'points', 1, 8)),
        ]), Panel::WIDE), 20);

        $h->on('player.name', $this->names(...), 30);
        $h->on('player.search', fn (string $query) => $this->main()->search($query));
    }

    public function health(Health $h): void
    {
        $settings = $h->settings();
        $ladders = new Ladders($settings);
        array_map($h->warn(...), $ladders->problems());
        foreach (array_diff_key($ladders->all(), [Ladders::MAIN => true]) as $ladder) {
            foreach (['ranks_players', 'ranks_players_history'] as $table) {
                $name = $ladder->table($table);
                // Only a warning: the main ladder works without this one.
                (new SchemaProbe())->table($settings->connectionNamed($ladder->connection), $name, ['steam_id', 'points', 'playtime', 'period']) === ProbeResult::Ready
                    ? $h->ok("Table $name of $ladder->name has what the module reads.")
                    : $h->warn("Table $name of $ladder->name could not be read, so that ladder will not open.");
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
}
