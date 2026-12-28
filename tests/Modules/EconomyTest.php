<?php

declare(strict_types=1);

namespace Tests\Modules;

use App\Core\Access\Presence;
use App\Core\Module\Hooks;
use App\Core\Support\Money;
use Modules\Economy\Wallets;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;

final class EconomyTest extends PluginTestCase
{
    private const string PLAYER = '76561198000000001';

    #[DataProvider('databases')]
    public function testCreditsMoveInOneStatement(string $uri): void
    {
        $settings = $this->pluginModule($uri, 'economy', 'default', 'economy');
        $settings->save(['wallets' => '["credits", "coins"]']);
        $wallets = new Wallets($settings);
        self::assertSame(['credits' => 0, 'coins' => 0], $wallets->of(self::PLAYER));

        $wallets->add(self::PLAYER, 'credits', 1050);
        $wallets->add(self::PLAYER, 'credits', 5);
        self::assertSame(1055, $wallets->balance(self::PLAYER, 'credits'), 'A row is made, then added to');
        self::assertFalse($wallets->take(self::PLAYER, 'credits', 1056));
        self::assertFalse($wallets->take(self::PLAYER, 'coins', 1), 'No row, nothing to take');
        self::assertTrue($wallets->take(self::PLAYER, 'credits', 1000));
        self::assertSame(55, $wallets->takeUpTo(self::PLAYER, 'credits', 9900));
        self::assertSame(0, $wallets->takeUpTo(self::PLAYER, 'credits', 1));
        self::assertSame(0, $wallets->balance(self::PLAYER, 'credits'));

        foreach (['76561198000000002' => 900, '76561198000000003' => 10_000] as $id => $amount) {
            $wallets->add((string) $id, 'credits', $amount);
            $wallets->add((string) $id, 'coins', 1);
        }
        self::assertSame(
            ['rows' => [['steamId' => '76561198000000003', 'balance' => 10_000], ['steamId' => '76561198000000002', 'balance' => 900]], 'total' => 2],
            $wallets->top('credits', 1),
            'By amount, not as text',
        );
        self::assertSame([['steamId' => '76561198000000002', 'balance' => 900]], $wallets->top('credits', 2, 1)['rows']);
    }

    public function testAmounts(): void
    {
        self::assertSame([50_000, 1250, 1205, 1], array_map(Money::parse(...), ['500', '12.5', '12.05', ' 0.01 ']));
        foreach (['', '0', '0.00', '-5', '1e3', '1,000', '1.005', '99999999999', "5\n5"] as $bad) {
            self::assertNull(Money::parse($bad), $bad);
        }
        self::assertSame(['5.00', '-0.05', '1,250', '12.50'], [Money::sql(500), Money::sql(-5), Money::format(125_000), Money::format(1250)]);
    }

    public function testNobodyIsTakenForOfflineWithoutKnowing(): void
    {
        $presence = static function (callable ...$listeners): ?string {
            $hooks = new Hooks(static fn () => null);
            foreach ($listeners as $listener) {
                $hooks->on('player.online', $listener);
            }

            return (new Presence($hooks))->reasonToWait(self::PLAYER);
        };
        self::assertNull($presence(static fn (): bool => false));
        self::assertNotNull($presence());
        self::assertNotNull($presence(static fn (): ?bool => null));
        self::assertNotNull($presence(static fn (): bool => false, static fn (): bool => true));
        self::assertNotNull($presence(static fn (): bool => false, static fn (): bool => throw new RuntimeException('down')));
    }
}
