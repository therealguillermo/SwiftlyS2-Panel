<?php

declare(strict_types=1);

namespace Tests\Db;

use App\Core\Db\{Connection, ConnectionInfo, DbException, Migrator, ProbeResult, SchemaProbe};
use App\Core\Settings;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;

final class MigratorTest extends DatabaseTestCase
{
    #[DataProvider('databases')]
    public function testRunsOnceAndFinishesAnInterruptedRun(string $uri): void
    {
        $db = $this->migrated($uri);
        $migrate = fn (): array => $this->migrator($db)->migrate(Migrator::CORE, SP_ROOT . '/app/migrations');
        self::assertSame([], $migrate());

        // As if it had stopped after some tables: no ledger row, one table missing.
        $db->execute('DELETE FROM sptest_migrations');
        $db->execute('DROP TABLE sptest_cron_runs');
        self::assertSame(['v0001', 'v0002'], $migrate());
        self::assertSame(ProbeResult::Ready, (new SchemaProbe())->table($db, 'sptest_cron_runs', ['task', 'last_run_at']));
    }

    #[DataProvider('databases')]
    public function testSettingsKeepTypesAndEmoji(string $uri): void
    {
        $db = $this->migrated($uri);
        $settings = new Settings($db, $this->tables());
        $settings->set('core', 'name', 'Northside 🔥');
        $settings->set('core', 'layout', ['nav' => 'left', 'order' => []]);
        $settings->set('core', 'layout', ['nav' => 'top', 'order' => []]);
        $fresh = new Settings($db, $this->tables());
        self::assertSame('Northside 🔥', $fresh->get('core', 'name'));
        self::assertSame(['nav' => 'top', 'order' => []], $fresh->get('core', 'layout'));
        self::assertNull($fresh->get('ranks', 'name'));
    }

    #[DataProvider('databases')]
    public function testASharedLedgerDoesNotVouchForAnotherPlugin(string $uri): void
    {
        $db = $this->connect($uri);
        $v = $db->quote('Version');
        $db->execute("CREATE TABLE sptest_versioninfo ($v BIGINT NOT NULL)");
        $db->execute("INSERT INTO sptest_versioninfo ($v) VALUES (20270219000000)"); // Admins only
        $probe = new SchemaProbe();
        self::assertSame(ProbeResult::Ready, $probe->migration($db, 'sptest_versioninfo', 20270219000000));
        self::assertSame(ProbeResult::Unusable, $probe->migration($db, 'sptest_versioninfo', 1793692800)); // Cookies
        self::assertSame(ProbeResult::Unusable, $probe->table($db, 'sptest_versioninfo', ['Version', 'Missing']));
        $db->execute('CREATE TABLE sptest_versioninfo_2 (version BIGINT NOT NULL)'); // as WeaponSkins names it
        $db->execute('INSERT INTO sptest_versioninfo_2 (version) VALUES (7)');
        self::assertSame(ProbeResult::Ready, $probe->migration($db, 'sptest_versioninfo_2', 7));
        self::assertSame(ProbeResult::Unusable, $probe->migration($db, 'sptest_versioninfo_2', 8));
    }

    #[DataProvider('databases')]
    public function testAFailedTransactionLeavesNothing(string $uri): void
    {
        $db = $this->migrated($uri);
        try {
            $db->transaction(function (Connection $db): void {
                $db->insert('sptest_cron_runs', ['task' => 'x', 'last_run_at' => null]);
                throw new RuntimeException('stop');
            });
        } catch (RuntimeException $e) {
            self::assertSame('stop', $e->getMessage());
        }
        self::assertSame(0, (int) $db->value('SELECT COUNT(*) FROM sptest_cron_runs'));
    }

    public function testAnOutageIsReportedWithoutItsPasswordAndIsNotAnEmptyDatabase(): void
    {
        $down = new Connection('admins', ConnectionInfo::parse('mysql://bob:hunter2@127.0.0.1:1/admins'));
        self::assertSame(ProbeResult::Unknown, (new SchemaProbe())->table($down, 'bans', ['Id']));
        $this->expectException(DbException::class);
        $this->expectExceptionMessageMatches('/^The database connection "admins" is unavailable\.$/');
        $this->migrator($down)->pending(Migrator::CORE, SP_ROOT . '/app/migrations');
    }
}
