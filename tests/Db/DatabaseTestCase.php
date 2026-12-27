<?php

declare(strict_types=1);

namespace Tests\Db;

use App\Core\Db\{Connection, ConnectionInfo, Dialect, Migrator, PanelTables};
use PHPUnit\Framework\TestCase;

/** Runs on SQLite in memory, and on the server in SP_TEST_DATABASE when set: mysql://user:pass@127.0.0.1:3306/panel_test */
abstract class DatabaseTestCase extends TestCase
{
    /** @var list<Connection> */
    private array $used = [];

    /** @return iterable<string, array{string}> */
    public static function databases(): iterable
    {
        yield 'SQLite' => ['sqlite://:memory:'];
        $server = getenv('SP_TEST_DATABASE');
        if (is_string($server) && $server !== '') {
            yield (string) parse_url($server, PHP_URL_SCHEME) => [$server];
        }
    }

    /** A test database holds only what this suite made: the prefix is its own. */
    protected function tables(): PanelTables
    {
        return new PanelTables('sptest_');
    }

    protected function connect(string $uri): Connection
    {
        $db = new Connection('test', ConnectionInfo::parse($uri));
        $this->used[] = $db;
        $this->dropTables($db);

        return $db;
    }

    protected function migrated(string $uri): Connection
    {
        $db = $this->connect($uri);
        $this->migrator($db)->migrate(Migrator::CORE, SP_ROOT . '/app/migrations');

        return $db;
    }

    protected function migrator(Connection $db): Migrator
    {
        return new Migrator($db, $this->tables(), sys_get_temp_dir() . '/sp-test-migrate.lock');
    }

    protected function tearDown(): void
    {
        array_map($this->dropTables(...), $this->used);
        $this->used = [];
    }

    private function dropTables(Connection $db): void
    {
        $sql = match ($db->dialect()) {
            Dialect::MySql => 'SELECT table_name AS name FROM information_schema.tables WHERE table_schema = DATABASE()',
            Dialect::PostgreSql => 'SELECT tablename AS name FROM pg_tables WHERE schemaname = current_schema()',
            Dialect::Sqlite => "SELECT name FROM sqlite_master WHERE type = 'table'",
        };
        foreach ($db->all($sql) as $row) {
            if (str_starts_with((string) $row['name'], 'sptest_')) {
                $db->execute("DROP TABLE {$db->quote((string) $row['name'])}");
            }
        }
    }
}
