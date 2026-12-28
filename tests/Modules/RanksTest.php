<?php

declare(strict_types=1);

namespace Tests\Modules;

use App\Core\Db\Connection;
use App\Core\Module\{Health, ModuleSettings};
use InvalidArgumentException;
use Modules\Ranks\{Combos, Ladders, Leaderboard, Module, Prestige, Tiers, Weapons};
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Texts;

final class RanksTest extends PluginTestCase
{
    private const string A = '76561198000000001';
    private const string B = '76561198000000002';
    private const string C = '76561198000000003';

    private static function at(string $day): int
    {
        return (int) strtotime("$day 00:00:00 UTC");
    }

    /** @param array<string, mixed> $figures */
    private function season(Connection $db, string $table, string $steamId, int $period, array $figures = []): void
    {
        $int = array_fill_keys(
            [
                'points',
                'kills',
                'deaths',
                'assists',
                'round_wins',
                'round_losses',
                'match_wins',
                'match_losses',
                'bombs_planted',
                'bombs_defused',
                'headshots',
                'hits',
                'misses',
                'playtime',
            ],
            0,
        );
        $db->insert(
            $table,
            $figures + [
                'steam_id' => (int) $steamId,
                'name' => "n$steamId",
                'period' => $period,
                'last_seen' => '2026-12-20 10:00:00',
            ] + ($table === 'ranks_players' ? ['first_seen' => '2026-10-01 10:00:00'] : []) + $int,
        );
    }

    private function board(ModuleSettings $settings): Leaderboard
    {
        return (new Ladders($settings))->board() ?? self::fail('The main ladder always exists');
    }

    #[DataProvider('databases')]
    public function testSeasonsAndAllTimeAreRankedAsThePluginDoes(string $uri): void
    {
        $settings = $this->pluginModule($uri, 'ranks', 'default', 'ranks');
        self::assertSame([], $settings->save(['startPoints' => '1000']));
        $db = $settings->connection('ranks');
        [$oct, $nov, $dec] = [self::at('2026-10-01'), self::at('2026-11-01'), self::at('2026-12-01')];
        $this->season($db, 'ranks_players', self::A, $dec, ['points' => 5000, 'kills' => 10]);
        $this->season($db, 'ranks_players', self::B, $dec, ['points' => 5000, 'kills' => 30]);
        $this->season($db, 'ranks_players', self::C, $nov, ['points' => 1500, 'kills' => 7]); // not back since November
        $this->season($db, 'ranks_players_history', self::A, $nov, ['points' => 9000, 'kills' => 5, 'name' => 'then']);
        $this->season($db, 'ranks_players_history', self::A, $oct, ['points' => 1200, 'kills' => 1]);
        $board = $this->board($settings);

        self::assertSame([$dec, [$dec, $nov, $oct]], [$board->current(), $board->periods()]);
        self::assertSame([self::A, self::B], array_column($board->page($dec, 'points', 1), 'steam_id'), 'Equal points go by SteamID');
        self::assertSame([self::B, self::A], array_column($board->page($dec, 'kills', 1), 'steam_id'));
        self::assertSame(
            [self::A, self::C],
            array_column($board->page($nov, 'points', 1), 'steam_id'),
            'A closed season also holds players not yet moved',
        );
        self::assertSame('then', $board->page($nov, 'points', 1)[0]['name']);
        self::assertSame([2, 2, 1, 3], array_map($board->total(...), [$dec, $nov, $oct, Leaderboard::ALL_TIME]));
        self::assertSame(
            [1, 1, 3],
            [$board->position(5000, $dec, 'points'), $board->position(30, $dec, 'kills'), $board->position(1500, Leaderboard::ALL_TIME, 'points')],
        );

        // 5000 + 9000 + 1200 with the 1000 that each season starts from counted once.
        $all = $board->player(self::A, Leaderboard::ALL_TIME);
        self::assertSame([13200, 16, 5000], [$all['points'] ?? null, $all['kills'] ?? null, $all['rank_points'] ?? null]);
        self::assertSame([$dec, $nov, $oct], array_column($board->seasons(self::A), 'period'));
        self::assertNull($board->player(self::C, $dec));
        self::assertSame([1, 1, 0, 0, 0, 0, 0], [...array_slice($board->distribution($nov), 0, 2), 0, 0, 0, 0, 0]);
        self::assertSame([self::A], array_column($board->page($dec, 'points; DROP TABLE x', 1, 1), 'steam_id'), 'An unknown column is points');
    }

    #[DataProvider('databases')]
    public function testSeasonsAreNamedAsThePluginNamesThem(string $uri): void
    {
        $settings = $this->pluginModule($uri, 'ranks', 'default', 'ranks');
        $db = $settings->connection('ranks');
        foreach ([0, self::at('2026-09-07'), self::at('2026-10-01'), self::at('2026-11-01')] as $i => $period) {
            $this->season($db, 'ranks_players_history', (string) (76561198000000010 + $i), $period);
        }
        $this->season($db, 'ranks_players', self::A, self::at('2027-01-01'));
        $board = $this->board($settings);
        self::assertSame(['ranks.season.initial', []], $board->label(0));
        self::assertSame(['ranks.season.from', ['date' => '2026-09-07']], $board->label(self::at('2026-09-07')));
        self::assertSame(['ranks.season.month', ['month' => 'ranks.month.10', 'year' => '2026']], $board->label(self::at('2026-10-01')));
        self::assertSame(
            ['ranks.season.from', ['date' => '2026-11-01']],
            $board->label(self::at('2026-11-01')),
            'Two months until the next is not a calendar month',
        );
        self::assertSame(['ranks.season.month', ['month' => 'ranks.month.1', 'year' => '2027']], $board->label(self::at('2027-01-01')));
    }

    #[DataProvider('databases')]
    public function testLaddersReadTheirOwnTablesAndAddOns(string $uri): void
    {
        $settings = $this->pluginModule($uri, 'ranks', 'default', 'ranks');
        $db = $settings->connection('ranks');
        self::assertSame([], $settings->save(['tablePrefix' => 'gone', 'tiers' => '{ "Ladder": { "Tiers": [ { "Name": "x" }, ] } }', 'ladders' => '[
            {"id": "elo", "name": "5v5", "type": "elo"}, // the unprefixed tables of this test
            {"id": "elo", "name": "again"}, {"id": "bad", "name": "x", "tablePrefix": "a;b"},
        ]']));
        $ladders = new Ladders($settings);
        self::assertSame(['main', 'elo'], array_keys($ladders->all()));
        self::assertCount(3, $ladders->problems());
        self::assertSame('gone_ranks_players', $ladders->all()['main']->table('ranks_players'));

        $elo = $ladders->board('elo') ?? self::fail('The second ladder is missing');
        $this->season($db, 'ranks_players', self::A, 5, ['points' => 1251]);
        $db->insert(
            'ranks_elopoints',
            [
                'steam_id' => (int) self::A,
                'period' => 5,
                'rating' => '1250.5000',
                'matches' => 12,
                'abandons' => 1,
                'updated_at' => '2026-12-20 10:00:00',
            ],
        );
        self::assertEquals([self::A => ['rating' => 1250.5, 'matches' => 12, 'abandons' => 1]], $elo->ratings([self::A, self::B]));
        self::assertSame('Level 6', $elo->ladder->tiers->of(1251)['name']);
        self::assertTrue($elo->hasWeapons());
        self::assertFalse($ladders->board()?->hasWeapons(), 'Servers without the add-on have no weapons tab');

        self::assertSame([], $settings->save(['tiers' => '']), 'Clearing the field brings the shipped ladder back');
        self::assertTrue((new Ladders($settings))->all()['main']->tiers->isPremier);

        // Ranks is checked before it is enabled, when nothing has been registered yet.
        $health = new Health($settings);
        (new Module())->health($health);
        self::assertSame('warn', $health->status());
    }

    public function testTiersComeFromThePluginsFileOrItsDefaults(): void
    {
        $tiers = Tiers::fromConfig(['Ladder' => ['Tiers' => [
            ['Name' => 'Top', 'Hex' => 'red" onload="', 'Points' => 100],
            ['Name' => 'Low', 'Hex' => '#ABCDEF', 'Points' => 0],
        ]]]);
        self::assertSame(['Low', 'Low', 'Top', 'Top'], array_map(static fn (int $p): string => $tiers->of($p)['name'], [-5, 99, 100, 900]));
        self::assertSame(['#ABCDEF', '#FFFFFF'], array_column($tiers->all, 'hex'));
        self::assertSame(['Top', null], [$tiers->after(50)['name'] ?? null, $tiers->after(100)]);
        self::assertSame([50.0, 100.0], [(float) $tiers->progress(50), (float) $tiers->progress(100)]);
        self::assertSame('Purple', Tiers::premier()->of(19_999)['name']);
        $this->expectException(InvalidArgumentException::class);
        Tiers::fromConfig(['Ladder' => ['Tiers' => []]]);
    }

    public function testWeaponsHaveReadableNames(): void
    {
        self::assertSame(
            ['M4A1-S', 'Knife Karambit', 'Fire', 'World'],
            array_map(
                static fn (string $w): string => Texts::of(Weapons::name($w)),
                ['weapon_m4a1_silencer', 'weapon_knife_karambit', 'inferno', 'world'],
            ),
        );
    }

    #[DataProvider('databases')]
    public function testCombosAreListedByHowOftenTheyLanded(string $uri): void
    {
        $settings = $this->pluginModule($uri, 'ranks', 'default', 'ranks');
        foreach (['knife_hs' => 2, 'my_own_combo' => 9, 'blind_nade' => 0] as $key => $count) {
            $settings->connection('ranks')->insert(
                'ranks_combos',
                ['steam_id' => (int) self::A, 'combo_key' => $key, 'count' => $count, 'last_at' => '2026-12-20 10:00:00'],
            );
        }
        self::assertTrue($this->board($settings)->hasCombos());
        self::assertSame(['my_own_combo' => 9, 'knife_hs' => 2], $this->board($settings)->combos(self::A));
        self::assertSame(
            ['Knife headshot', 'Shank', 'My own combo'],
            [Texts::of(Combos::name('knife_hs', [])), Combos::name('knife_hs', ['knife_hs' => 'Shank']), Combos::name('my_own_combo', null)],
        );
    }

    public function testPrestigeFollowsFromThePoints(): void
    {
        $prestige = Prestige::fromConfig(['Main' => ['Levels' => [
            ['Level' => 2, 'MinimumPoints' => 80000],
            ['Level' => 1, 'MinimumPoints' => 40000],
        ]]]);
        self::assertSame(
            [[0, 40000], [1, 80000], [2, null]],
            array_map(static fn (int $p): array => [$prestige->level($p), $prestige->next($p)], [39999, 40000, 80000]),
        );
        self::assertSame([], Prestige::fromConfig([])->levels);
        $this->expectException(InvalidArgumentException::class);
        Prestige::fromConfig(['Levels' => [['Level' => 1]]]);
    }
}
