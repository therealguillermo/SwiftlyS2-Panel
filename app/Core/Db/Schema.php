<?php

declare(strict_types=1);

namespace App\Core\Db;

use InvalidArgumentException;

defined('SP_ROOT') || exit;

/**
 * Creates the panel's own tables on every supported database. It cannot touch a plugin's: every name gets the
 * panel's prefix. Tables and indexes are guarded one by one, because MySQL commits each DDL statement on its own and
 * a run that stopped half way must be able to finish later.
 */
final readonly class Schema
{
    public function __construct(private Connection $db, private PanelTables $tables)
    {
    }

    /**
     * Column types: id, int, bigint, bool, datetime, text, string:N, char:N. A leading ? allows NULL, and
     * "= value" sets a default: 'string:128 = ' or 'int = 0'.
     *
     * @param array<string, string> $columns
     * @param list<string> $primary not needed when a column is an id
     * @param array<string, list<string>> $unique suffix => columns
     * @param array<string, list<string>> $indexes suffix => columns
     */
    public function create(string $table, array $columns, array $primary = [], array $unique = [], array $indexes = []): void
    {
        $db = $this->db;
        $mysql = $db->dialect() === Dialect::MySql;
        $name = $this->tables->name($table);
        $list = static fn (array $cols): string => implode(', ', array_map($db->quote(...), $cols));

        $lines = [];
        foreach ($columns as $column => $type) {
            $lines[] = $db->quote($column) . ' ' . $this->column($type);
        }
        if ($primary !== []) {
            $lines[] = "PRIMARY KEY ({$list($primary)})";
        }
        if ($mysql) { // inside CREATE TABLE, so the table and its keys appear together or not at all
            foreach ($unique as $suffix => $cols) {
                $lines[] = "UNIQUE KEY {$db->quote("ux_{$name}_$suffix")} ({$list($cols)})";
            }
            foreach ($indexes as $suffix => $cols) {
                $lines[] = "KEY {$db->quote("ix_{$name}_$suffix")} ({$list($cols)})";
            }
        }
        $db->execute("CREATE TABLE IF NOT EXISTS {$db->quote($name)} (\n  " . implode(",\n  ", $lines) . "\n)"
            . ($mysql ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : ''));
        if (!$mysql) {
            foreach ($unique as $suffix => $cols) {
                $db->execute("CREATE UNIQUE INDEX IF NOT EXISTS {$db->quote("ux_{$name}_$suffix")} ON {$db->quote($name)} ({$list($cols)})");
            }
            foreach ($indexes as $suffix => $cols) {
                $db->execute("CREATE INDEX IF NOT EXISTS {$db->quote("ix_{$name}_$suffix")} ON {$db->quote($name)} ({$list($cols)})");
            }
        }
    }

    private function column(string $definition): string
    {
        if (!preg_match('/^(\?)?([a-z]+)(?::(\d+))?(?: = (.*))?$/Ds', $definition, $m, PREG_UNMATCHED_AS_NULL)) {
            throw new InvalidArgumentException("The column type \"$definition\" is not understood.");
        }
        [, $nullable, $type, $size, $default] = $m;
        $dialect = $this->db->dialect();
        if ($type === 'id') {
            return match ($dialect) {
                Dialect::MySql => 'BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY',
                Dialect::PostgreSql => 'BIGSERIAL PRIMARY KEY',
                Dialect::Sqlite => 'INTEGER PRIMARY KEY AUTOINCREMENT',
            };
        }
        $sql = match ($type) {
            'int' => 'INTEGER',
            'bigint' => 'BIGINT',
            'bool' => 'SMALLINT',
            'datetime' => $dialect === Dialect::PostgreSql ? 'TIMESTAMP(0)' : 'DATETIME',
            'text' => $dialect === Dialect::MySql ? 'MEDIUMTEXT' : 'TEXT',
            'string' => "VARCHAR($size)",
            'char' => "CHAR($size)",
            default => throw new InvalidArgumentException("There is no column type $type."),
        };
        if ($default !== null) {
            $sql .= ' DEFAULT ' . (in_array($type, ['int', 'bigint', 'bool'], true) ? (string) (int) $default : "'" . str_replace("'", "''", $default) . "'");
        }

        return $sql . ($nullable === null ? ' NOT NULL' : ' NULL');
    }
}
