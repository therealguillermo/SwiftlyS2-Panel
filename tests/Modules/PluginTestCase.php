<?php

declare(strict_types=1);

namespace Tests\Modules;

use App\Core\{Config, Settings};
use App\Core\Db\{Connection, ConnectionManager, Dialect};
use App\Core\Module\{Manifest, ModuleSettings};
use Tests\Db\DatabaseTestCase;

/** A module against the tables its plugin makes, which carry the plugin's own names. */
abstract class PluginTestCase extends DatabaseTestCase
{
    /** @var list<array{Connection, string}> */
    private array $made = [];

    protected Connection $panel;

    /** The module's settings on a database that holds the plugin's tables. */
    protected function pluginModule(string $uri, string $module, string $connection, string $plugin): ModuleSettings
    {
        $this->panel = $this->migrated($uri);
        $connections = new ConnectionManager(new Config(['connections' => ['default' => $uri, $connection => $uri]]));
        $this->pluginTables($connections->get($connection), require __DIR__ . "/../fixtures/plugins/$plugin.php");

        return new ModuleSettings(Manifest::read(SP_ROOT . "/modules/$module"), new Settings($this->panel, $this->tables()), $connections);
    }

    /** @param array<string, array<string, mixed>> $tables as in tests/fixtures/plugins */
    protected function pluginTables(Connection $db, array $tables): void
    {
        $id = $db->dialect() === Dialect::MySql ? 'BIGINT PRIMARY KEY AUTO_INCREMENT' : ($db->dialect() === Dialect::Sqlite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'BIGSERIAL PRIMARY KEY');
        foreach ($tables as $table => $columns) {
            $unique = $columns['unique'] ?? []; // a list of columns; an upsert needs the plugin's key
            unset($columns['unique']);
            $defs = array_map(static fn (string $c, string $type): string => $db->quote($c) . ' ' . match (true) {
                $type === 'id' => $id,
                str_ends_with($type, ' NULL') => $type,
                default => "$type NOT NULL",
            }, array_keys($columns), $columns);
            if ($unique !== []) {
                $defs[] = 'UNIQUE (' . implode(', ', array_map($db->quote(...), $unique)) . ')';
            }
            // No IF NOT EXISTS and no DROP before it: on a database with a real plugin this must stop here.
            $db->execute("CREATE TABLE {$db->quote($table)} (" . implode(', ', $defs) . ')' . ($db->dialect() === Dialect::MySql ? ' DEFAULT CHARSET=utf8mb4' : ''));
            $this->made[] = [$db, $table];
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->made as [$db, $table]) {
            $db->execute("DROP TABLE {$db->quote($table)}");
        }
        $this->made = [];
        parent::tearDown();
    }
}
