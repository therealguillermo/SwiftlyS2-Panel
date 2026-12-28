<?php

declare(strict_types=1);

namespace Tests\Modules;

use App\Core\Db\Connection;
use App\Core\Module\ModuleSettings;
use InvalidArgumentException;
use Modules\Vipcore\{Grant, Grants, Groups};
use PHPUnit\Framework\Attributes\DataProvider;

final class VipcoreTest extends PluginTestCase
{
    private const string PLAYER = '76561198000000001';
    private const int ACCOUNT = 39734273;
    private const string GROUPS = <<<'JSONC'
        { // as VIPCore ships it
          "vip_groups": { "Groups": {
            "SILVER": { "Weight": 1, "Values": { "vip.health": { "Health": 110 } } },
            "GOLD": { "Weight": 10, "Values": { "vip.health": { "Health": 150 }, "vip.flags": { "Permissions": "vip, admins.chat," }, }, },
          } }
        }
        JSONC;

    private Connection $db;

    private function module(string $uri): Grants
    {
        $settings = $this->pluginModule($uri, 'vipcore', 'default', 'vipcore');
        self::assertSame([], $settings->save(['groups' => self::GROUPS]));
        $this->db = $settings->connection('vipcore');
        $this->db->insert('vip_servers', ['serverIp' => '1.2.3.4', 'port' => 27015]);

        return $this->fresh($settings);
    }

    private function fresh(ModuleSettings $settings): Grants
    {
        return new Grants($settings, new Groups($settings));
    }

    private function row(int $account, int $sid, string $group, int $expires, int $granted = 5): void
    {
        $this->db->insert(
            'vip_users',
            [
                'account_id' => $account,
                'name' => 'x',
                'lastvisit' => 1,
                'sid' => $sid,
                'group' => $group,
                'expires' => $expires,
                'granted' => $granted,
            ],
        );
    }

    public function testTheGroupsAreReadFromThePluginsOwnFile(): void
    {
        $settings = $this->pluginModule('sqlite://:memory:', 'vipcore', 'default', 'vipcore');
        $settings->save(['groups' => self::GROUPS, 'perks' => '{"gold": "More"}']);
        $groups = new Groups($settings);
        self::assertSame(['gold', 'silver'], array_keys($groups->all()), 'By weight');
        self::assertSame(
            ['name' => 'GOLD', 'weight' => 10, 'features' => ['vip.health', 'vip.flags'], 'permissions' => ['vip', 'admins.chat'], 'text' => 'More'],
            $groups->all()['gold'],
        );
        self::assertSame(['legend', 'gold', 'muted'], [$groups->tone('Gold'), $groups->tone('silver'), $groups->tone('gone')]);
        self::assertLessThan($groups->weight('silver'), $groups->weight('gone'));
    }

    #[DataProvider('databases')]
    public function testWhatAPlayerHasIsReadInBothForms(string $uri): void
    {
        $grants = $this->module($uri);
        $soon = time() + 3600;
        $this->row(self::ACCOUNT, 1, 'silver', $soon);
        $this->row((int) self::PLAYER, 1, 'SILVER2', 0);
        $this->row((int) self::PLAYER, 1, 'Gold', $soon);
        $this->row(self::ACCOUNT, 0, 'GOLD', 0);
        $this->row(self::ACCOUNT, 1, 'GOLD', $soon + 60);
        $this->row(self::ACCOUNT, 2, 'GOLD', time() - 5);
        $this->row(self::ACCOUNT + 1, 0, 'GOLD', 0);
        self::assertSame(
            [['GOLD', 1, $soon + 60], ['GOLD', 0, 0], ['silver', 1, $soon], ['SILVER2', 1, 0]],
            array_map(static fn (Grant $g): array => [$g->group, $g->server, $g->expires], $grants->of(self::PLAYER)),
            'Weight first, then the server\'s own; one of two forms',
        );
        self::assertSame(
            ['gold' => 2, 'silver' => 1, 'silver2' => 1],
            array_intersect_key($grants->counts(), ['gold' => 1, 'silver' => 1, 'silver2' => 1]),
        );
        self::assertSame(6, $grants->page(['q' => '', 'group' => ''], 1)['total'], 'What has run out is not listed');
        self::assertSame(3, $grants->page(['q' => self::PLAYER, 'group' => 'gold'], 1)['total']);
        self::assertSame(0, $grants->page(['q' => '%', 'group' => ''], 1)['total']);
    }

    #[DataProvider('databases')]
    public function testGrantsAreWrittenAsVipServiceWritesThem(string $uri): void
    {
        $grants = $this->module($uri);
        $all = fn (): array => $this->db->all("SELECT account_id, sid, {$this->db->quote('group')} AS g, expires, granted, name FROM {$this->db->quote('vip_users')} ORDER BY sid, account_id");
        $now = time();
        $new = $grants->give(self::PLAYER, 'Ace 🎯', 'gold', 1, 3600);
        self::assertEqualsWithDelta($now + 3600, $new->expires, 2);
        self::assertSame(
            [self::ACCOUNT, 1, 'GOLD', $new->expires, 'Ace'],
            [(int) $all()[0]['account_id'], (int) $all()[0]['sid'], $all()[0]['g'], (int) $all()[0]['expires'], $all()[0]['name']],
        );

        self::assertSame($new->expires + 60, $grants->give(self::PLAYER, 'x', 'Gold', 1, 60)->expires, 'What is left is added');
        $grants->give(self::PLAYER, 'x', 'GOLD', 1, 0);
        self::assertCount(1, $all());
        try {
            $grants->give(self::PLAYER, 'x', 'GOLD', 1, 60);
            self::fail('A permanent one would have become a short one');
        } catch (InvalidArgumentException) {
            self::assertSame(0, (int) $all()[0]['expires']);
        }

        $this->row((int) self::PLAYER, 0, 'Silver', $now - 100, 7);
        $late = $grants->give(self::PLAYER, 'x', 'SILVER', 0, 60);
        self::assertSame([(int) self::PLAYER, 'Silver'], [(int) $all()[0]['account_id'], $all()[0]['g']], 'A row keeps its form');
        self::assertEqualsWithDelta($now + 60, $late->expires, 2);
        self::assertGreaterThanOrEqual($now, $late->granted, 'One that had run out starts anew');

        $this->row(self::ACCOUNT, 0, 'Silver', 0);
        self::assertSame(['Silver', 'Silver'], array_column($grants->remove(self::PLAYER, 'silver', 0), 'group'), 'Both forms, for the audit log');
        self::assertSame([], $grants->remove(self::PLAYER, 'silver', 0));
        self::assertSame(['GOLD'], array_column($all(), 'g'), 'Both forms of the one, and nothing else');

        foreach ([['PLATINUM', 1], ['GOLD', 9]] as [$group, $server]) {
            try {
                $grants->give(self::PLAYER, 'x', $group, $server, 60);
                self::fail("$group on $server went through");
            } catch (InvalidArgumentException) {
            }
        }
    }
}
