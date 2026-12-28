<?php

declare(strict_types=1);

namespace Tests\Modules;

use App\Core\Access\Presence;
use App\Core\Db\Connection;
use App\Core\Module\{Hooks, ModuleSettings};
use App\Core\Settings;
use App\Core\Support\Log;
use InvalidArgumentException;
use Modules\Economy\Wallets;
use Modules\Shop\{Catalog, Cookies, Inventory, Ledger, Look, Refused, Rules, Shop};
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;

final class ShopTest extends PluginTestCase
{
    private const string PLAYER = '76561198000000001';
    private const string OTHER = '76561198000000002';
    private const string TRACERS = <<<'JSONC'
        { "Main": { "Settings": { "Category": "" }, "Items": [
          { "Id": " Red_Tracer ", "DisplayNameKey": "item.temporary.name", "Color": "Red", "Price": 450, "DurationSeconds": 5400, "type": "temporary", },
          { "Id": "gold_tracer", "DisplayNameKey": "item.permanent.name", "Color": "#FFD700", "ColorDisplayName": "Golden", "Price": 1001, "Type": "Permanent", "RequiredPermission": "shop.gold" },
          { "Id": "ct_tracer", "DisplayName": "Mine", "Color": "Team", "Price": 10, "SellPrice": 0, "Type": "Permanent", "Team": "ct" },
          { "Id": "bad", "Price": 0, "Type": "Permanent" }, // the module skips these two
          { "Id": "endless", "Price": 5, "Type": "Temporary" }
        ] } }
        JSONC;

    private Connection $cookies;
    private ModuleSettings $settings;
    private Wallets $wallets;
    private Ledger $ledger;
    private bool $isPlaying = false;

    private function shop(string $uri, string $config = '{}'): Shop
    {
        $this->wallets = new Wallets($this->pluginModule($uri, 'economy', 'default', 'economy'));
        $ledger = $this->pluginModule($uri, 'shop', 'default', 'shopcore');
        $this->settings = $this->pluginModule($uri, 'shop', 'cookies', 'cookies');
        $ledger->save(['ledger' => true]);
        $this->ledger = new Ledger($ledger, new Log(sys_get_temp_dir()));
        $this->settings->save(['config' => $config]);
        $this->cookies = $this->settings->connection('cookies');
        (new Catalog($this->settings))->import('Shop_Tracers', self::TRACERS);

        return $this->on($this->wallets);
    }

    private function on(Wallets $wallets): Shop
    {
        $hooks = new Hooks(static fn () => null);
        $hooks->on('player.online', fn (): bool => $this->isPlaying);

        return new Shop(
            new Catalog($this->settings),
            new Rules($this->settings),
            $this->inventory(),
            $wallets,
            $this->ledger,
            new Presence($hooks),
            static fn (string $id): array => $id === self::PLAYER ? ['shop.*'] : [],
        );
    }

    private function inventory(): Inventory
    {
        return new Inventory(new Cookies($this->settings));
    }

    /** @return array<string, mixed> */
    private function data(string $steamId = self::PLAYER): array
    {
        $q = $this->cookies->quote(...);

        return (array) json_decode(
            (string) $this->cookies->value(
                "SELECT {$q('Data')} FROM {$q('PlayerCookies')} WHERE {$q('SteamId64')} = :id ORDER BY {$q('Id')} LIMIT 1",
                ['id' => (int) $steamId],
            ),
            true,
        );
    }

    private function no(string $reason, callable $act): void
    {
        try {
            $act();
        } catch (Refused $no) {
            self::assertSame($reason, $no->reason);

            return;
        }
        self::fail("It went through instead of \"$reason\"");
    }

    public function testModulesAreReadAsTheyReadThemselves(): void
    {
        $settings = $this->pluginModule('sqlite://:memory:', 'shop', 'cookies', 'cookies');
        $catalog = new Catalog($settings);
        $catalog->import('Shop_Tracers', self::TRACERS);
        $items = $catalog->items();
        self::assertSame(['ct_tracer', 'red_tracer', 'gold_tracer'], array_keys($items), 'By price');
        self::assertSame(
            ['Red Tracer (1 Hour 30 Minutes)', 'Golden Tracer (Perm)', 'Mine'],
            [$items['red_tracer']->name, $items['gold_tracer']->name, $items['ct_tracer']->name],
        );
        self::assertSame(
            ['Visuals', 'Tracers', 'red', 'Temporary', true],
            [
                $items['red_tracer']->category,
                $items['red_tracer']->subcategory,
                $items['red_tracer']->color,
                $items['red_tracer']->type,
                $items['red_tracer']->isForWeb(),
            ],
        );
        self::assertSame(['CT', false], [$items['ct_tracer']->team, $items['ct_tracer']->isForWeb()]);
        self::assertCount(2, $catalog->problems());

        $catalog->import('Shop_VIP', '{"Main": {"Items": [{"Id": "vip_gold", "Group": "GOLD", "Price": 5000, "ShopDurationHours": 720}]}}');
        $catalog->import('Shop_DecoyTeleport', '{"Main": {"Decoy": {"Id": "decoy_teleport", "Price": 3000}}}');
        $catalog->import(
            'Shop_Mine',
            '{"Main": {"Settings": {"Category": "Fun > Hats/Big"}, "Items": [{"Id": "hat", "Price": 5, "Type": "Permanent"}, {"Id": "RED_TRACER", "Price": 5, "Type": "Permanent"}]}}',
        );
        self::assertSame(
            [false, false, false],
            array_map(static fn (string $id): bool => $catalog->item($id)?->isForWeb() ?? true, ['vip_gold', 'decoy_teleport', 'hat']),
            'Bought in game, and a module nobody has checked',
        );
        self::assertSame(
            ['Fun', 'Hats / Big', 'Shop_Mine'],
            [$catalog->item('HAT')?->category, $catalog->item('hat')?->subcategory, $catalog->item('hat')?->module],
        );
        self::assertCount(1, array_filter($catalog->items(), static fn ($i): bool => $i->id === 'red_tracer'), 'An id is taken once');
        $catalog->sellOnWeb('Shop_Mine', true);
        self::assertTrue($catalog->item('hat')?->isForWeb());

        $catalog->import('Shop_Rewards', '{"Main": {"Kill": 3, "MVP": 0}}');
        self::assertSame(['Kill' => 3, 'Headshot' => 5, 'Assist' => 1, 'RoundWon' => 5, 'MatchWon' => 10], $catalog->rewards());
        foreach ([['Shop_Bhop', '{"Main": {}}'], ['Shop_Bhop', 'oops'], ['../x', self::TRACERS]] as [$module, $file]) {
            try {
                $catalog->import($module, $file);
                self::fail("$module: $file was taken");
            } catch (InvalidArgumentException) {
            }
        }
    }

    #[DataProvider('databases')]
    public function testBuyingAndSelling(string $uri): void
    {
        $shop = $this->shop($uri);
        $this->no('credits', static fn () => $shop->buy(self::PLAYER, 'Ace', 'red_tracer'));
        $this->wallets->add(self::PLAYER, 'credits', 200_000);

        $this->isPlaying = true;
        $this->no('playing', static fn () => $shop->buy(self::PLAYER, 'Ace', 'red_tracer'));
        $this->isPlaying = false;

        self::assertSame('red_tracer', $shop->buy(self::PLAYER, 'Ace', 'RED_tracer')->id);
        self::assertSame(['shopcore:item:owned:red_tracer' => true], $this->data(), 'Not equipped and without an end');
        self::assertSame(155_000, $shop->credits(self::PLAYER));
        $this->no('owned', static fn () => $shop->buy(self::PLAYER, 'Ace', 'red_tracer'));
        $this->no('ingame', static fn () => $shop->buy(self::PLAYER, 'Ace', 'ct_tracer'));
        $this->no('gone', static fn () => $shop->buy(self::PLAYER, 'Ace', 'nope'));
        $this->wallets->add(self::OTHER, 'credits', 200_000);
        $this->no('permission', static fn () => $shop->buy(self::OTHER, 'Bob', 'gold_tracer'));
        $shop->buy(self::PLAYER, 'Ace', 'gold_tracer');

        self::assertSame(501, $shop->sell(self::PLAYER, 'Ace', 'gold_tracer'), 'Half of 1001, rounded away from zero');
        self::assertSame(['shopcore:item:owned:red_tracer' => true], $this->data());
        self::assertSame(155_000 - 100_100 + 50_100, $shop->credits(self::PLAYER));
        $this->no('notowned', static fn () => $shop->sell(self::PLAYER, 'Ace', 'gold_tracer'));
        $this->no('nosale', static fn () => $shop->sell(self::PLAYER, 'Ace', 'ct_tracer'));

        self::assertSame(
            [
                ['sell', 50_100, 105_000, 'Golden Tracer (Perm)', true],
                ['purchase', 100_100, 54_900, 'Golden Tracer (Perm)', true],
                ['purchase', 45_000, 155_000, 'Red Tracer (1 Hour 30 Minutes)', true],
            ],
            array_map(
                static fn (array $x): array => [$x['action'], $x['amount'], $x['balance'], $x['item'], $x['web']],
                $this->ledger->of(self::PLAYER),
            ),
        );
        self::assertSame(['purchase', 'purchase'], array_column($this->ledger->page('purchase', 1)['rows'], 'action'));
        self::assertCount(2, $this->ledger->page('purchase', 1, self::PLAYER, true)['rows']);
        self::assertSame([], $this->ledger->page('', 1, '76561198999999999')['rows']);
        self::assertSame([], $this->ledger->page('', 1, '100%_')['rows'], 'Wildcards are only text');
        $first = $this->ledger->page('purchase', 1)['rows'][0];
        self::assertContains($first['item'], array_column($this->ledger->page('', 1, mb_strtoupper($first['item']))['rows'], 'item'));
        $day = $this->ledger->figures(time() - 60);
        self::assertSame([2, count($this->ledger->page('', 1)['rows'])], [$day['purchases'], $day['web']]);
        self::assertSame(array_sum(array_column($this->ledger->page('purchase', 1)['rows'], 'amount')), $day['spent']);
    }

    #[DataProvider('databases')]
    public function testAFailedStepIsPutRight(string $uri): void
    {
        $shop = $this->shop($uri);
        $this->wallets->add(self::PLAYER, 'credits', 100_000);
        $this->cookies->insert('PlayerCookies', ['SteamId64' => (int) self::PLAYER, 'Data' => 'broken']);
        $this->cookies->insert('PlayerCookies', ['SteamId64' => (int) self::OTHER, 'Data' => '{"n": 18446744073709551615}']);
        foreach ([self::PLAYER, self::OTHER] as $id) {
            try {
                $this->inventory()->give($id, 'red_tracer');
                self::fail('It wrote over data it cannot read');
            } catch (RuntimeException) {
            }
        }
        try {
            $shop->buy(self::PLAYER, 'Ace', 'red_tracer');
            self::fail('It sold without an inventory');
        } catch (RuntimeException) {
            self::assertSame(100_000, $shop->credits(self::PLAYER));
        }
    }

    #[DataProvider('databases')]
    public function testTheSharedRowKeepsWhatOthersWrote(string $uri): void
    {
        $this->shop($uri);
        $past = time() - 5;
        $soon = time() + 500;
        $row = '{"vip.health":{},"list":[],"f":1.0,"shopcore:item:owned:a":true,"shopcore:item:enabled:a":true,"shopcore:item:expireat:a":' . $past
            . ',"shopcore:item:owned:b":false,"shopcore:item:enabled:c":true,"shopcore:item:owned:d":true,"shopcore:item:expireat:d":' . $soon . '}';
        $this->cookies->insert('PlayerCookies', ['SteamId64' => (int) self::PLAYER, 'Data' => $row . str_repeat(' ', 300)]);
        $this->cookies->insert('PlayerCookies', ['SteamId64' => (int) self::PLAYER, 'Data' => '{"shopcore:item:owned:z":true}']);
        $inventory = $this->inventory();
        $owned = $inventory->of(self::PLAYER);
        ksort($owned);
        self::assertSame(
            ['c' => [true, 0], 'd' => [false, $soon]],
            array_map(static fn ($o): array => [$o->isEquipped, $o->expires], $owned),
            'Run out, never owned, from an old version, and running',
        );

        self::assertTrue($inventory->give(self::PLAYER, 'a'));
        self::assertSame(
            ['shopcore:item:owned:a' => true],
            array_intersect_key($this->data(), ['shopcore:item:owned:a' => 1, 'shopcore:item:enabled:a' => 1, 'shopcore:item:expireat:a' => 1]),
            'What had run out starts anew',
        );
        $keys = $inventory->take(self::PLAYER, 'd');
        self::assertNotNull($keys);
        self::assertArrayNotHasKey('shopcore:item:owned:d', $this->data());
        $inventory->putBack(self::PLAYER, $keys);
        self::assertSame($soon, $inventory->of(self::PLAYER)['d']->expires);
        $q = $this->cookies->quote(...);
        $rows = array_column($this->cookies->all("SELECT {$q('Data')} FROM {$q('PlayerCookies')} ORDER BY {$q('Id')}"), 'Data');
        self::assertStringContainsString('"vip.health":{},"list":[],"f":1.0', (string) $rows[0], 'Others\' values stay as they are');
        self::assertSame('{"shopcore:item:owned:z":true}', $rows[1], 'Only the row that Cookies reads');
    }

    #[DataProvider('databases')]
    public function testCreditsMoveByShopCoresRules(string $uri): void
    {
        $shop = $this->shop(
            $uri,
            '{"Main": {"Credits": {"WalletName": "coins", "Transfer": {"MinimumAmount": 10}, "AdminAdjustments": {"ClampRemovalToAvailableBalance": false}}}}',
        );
        $shop->giveCredits(self::PLAYER, 'Ace', 100);
        self::assertSame(10_000, $this->wallets->balance(self::PLAYER, 'coins'));
        $this->no('self', static fn () => $shop->gift(self::PLAYER, 'Ace', self::PLAYER, 'Ace', 50));
        $this->no('minimum', static fn () => $shop->gift(self::PLAYER, 'Ace', self::OTHER, 'Bob', 9));
        $this->no('credits', static fn () => $shop->gift(self::PLAYER, 'Ace', self::OTHER, 'Bob', 101));
        $shop->gift(self::PLAYER, 'Ace', self::OTHER, 'Bob', 40);
        self::assertSame([6000, 4000], [$shop->credits(self::PLAYER), $shop->credits(self::OTHER)]);
        self::assertSame(['credits_subtract', 'credits_add'], array_column($this->ledger->of(self::PLAYER), 'action'));

        $this->no('toolittle', static fn () => $shop->removeCredits(self::PLAYER, 'Ace', 61));
        $this->settings->save(['config' => '{"Credits": {"WalletName": "coins", "Transfer": {"Enabled": false}}}']);
        $shop = $this->on($this->wallets);
        self::assertSame(6000, $shop->removeCredits(self::PLAYER, 'Ace', 61), 'ShopCore\'s default takes what there is');
        $this->no('toolittle', static fn () => $shop->removeCredits(self::PLAYER, 'Ace', 1));
        $this->no('nogifts', static fn () => $shop->gift(self::OTHER, 'Bob', self::PLAYER, 'Ace', 1));

        $shop->grant(self::OTHER, 'gold_tracer');
        $this->no('owned', static fn () => $shop->grant(self::OTHER, 'gold_tracer'));
        $shop->revoke(self::OTHER, 'Gold_Tracer');
        $this->no('notowned', static fn () => $shop->revoke(self::OTHER, 'gold_tracer'));
        $this->isPlaying = true;
        $this->no('playing', static fn () => $shop->grant(self::OTHER, 'gold_tracer'));
        $this->no('playing', static fn () => $shop->removeCredits(self::OTHER, 'Bob', 1));
        $shop->giveCredits(self::OTHER, 'Bob', 1);
    }

    public function testAStreakOfRewardsIsOneLine(): void
    {
        $db = $this->pluginModule('sqlite://:memory:', 'shop', 'default', 'shopcore');
        $db->save(['ledger' => true]);
        $ledger = new Ledger($db, new Log(sys_get_temp_dir()));
        foreach ([[1000, 'credits_add', 2], [1100, 'credits_add', 5], [1950, 'credits_add', 2], [2000, 'purchase', 9], [2010, 'credits_add', 2]] as [$at, $action, $amount]) {
            $db->connection('ledger')->insert(
                'shopcore_ledger',
                [
                    'TimestampUnixSeconds' => $at,
                    'SteamId' => (int) self::PLAYER,
                    'PlayerId' => 3,
                    'PlayerName' => 'Ace',
                    'Action' => $action,
                    'Amount' => $amount,
                    'BalanceAfter' => 0,
                ],
            );
        }
        self::assertSame(
            [[2010, 200, 1], [2000, 900, 1], [1950, 700, 2], [1000, 200, 1]],
            array_map(static fn (array $x): array => [$x['time'], $x['amount'], $x['count']], $ledger->of(self::PLAYER)),
        );
    }

    public function testEveryRefusalHasItsText(): void
    {
        $texts = (array) json_decode((string) file_get_contents(SP_ROOT . '/app/lang/en.json'), true);
        $source = implode(
            '',
            array_map(static fn (string $f): string => (string) file_get_contents(SP_ROOT . "/modules/shop/src/$f.php"), ['Shop', 'ShopController']),
        );
        self::assertGreaterThan(10, preg_match_all("/new Refused\(\s*'([a-z]+)'/", $source, $m));
        foreach (array_unique($m[1]) as $reason) {
            self::assertArrayHasKey("shop.no.$reason", $texts);
        }
    }

    #[DataProvider('databases')]
    public function testTheOwnerChoosesIconsAndPictures(string $uri): void
    {
        $look = new Look(new Settings($this->migrated($uri), $this->tables()));
        self::assertSame(
            [['icon' => 'gem', 'tone' => 'gold'], ['icon' => 'tag-fill', 'tone' => 'muted']],
            [$look->category('VIP'), $look->category('Pets')],
        );
        $picture = 'uploads/shop/' . str_repeat('a', 24) . '.webp';
        $look->savePictures(['pet_dog' => $picture, 'x' => '../config/config.php']);
        $look->saveCategories(['Pets' => ['icon' => 'heart-fill', 'tone' => 'danger'], 'VIP' => ['icon' => '"><b>', 'tone' => 'x']]);
        self::assertSame(['icon' => 'heart-fill', 'tone' => 'danger'], $look->category('Pets'));
        self::assertSame(['icon' => 'gem', 'tone' => 'gold'], $look->category('VIP'));
        self::assertSame(['pet_dog' => $picture], $look->pictures());
    }
}
