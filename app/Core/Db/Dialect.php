<?php

declare(strict_types=1);

namespace App\Core\Db;

use App\Core\I18n\Refusal;
use InvalidArgumentException;

defined('SP_ROOT') || exit;

/** What differs between the databases SwiftlyS2 plugins run on. MariaDB is MySql here. */
enum Dialect: string
{
    case MySql = 'mysql';
    case PostgreSql = 'pgsql';
    case Sqlite = 'sqlite';

    /** Accepts SwiftlyS2's driver names as well as PDO's. */
    public static function fromDriver(string $driver): self
    {
        return match (strtolower($driver)) {
            'mysql', 'mariadb' => self::MySql,
            'postgresql', 'postgres', 'pgsql' => self::PostgreSql,
            'sqlite', 'sqlite3' => self::Sqlite,
            default => throw new Refusal('install.no.driver', ['driver' => $driver]),
        };
    }

    /** For names that cannot be bound as parameters: table affixes, sort columns. */
    public function quote(string $identifier): string
    {
        if (!preg_match('/^[A-Za-z0-9_]+$/D', $identifier)) {
            throw new InvalidArgumentException('An SQL identifier may hold only letters, digits and underscores.');
        }

        return $this === self::MySql ? "`$identifier`" : "\"$identifier\"";
    }

    /**
     * One statement, on a primary or unique key that must exist.
     *
     * @param list<string> $columns
     * @param list<string> $keys
     */
    public function upsert(string $table, array $columns, array $keys): string
    {
        $update = array_values(array_diff($columns, $keys));
        if ($keys === [] || $update === []) {
            throw new InvalidArgumentException('An upsert needs key columns and at least one other column.');
        }
        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s)',
            $this->quote($table),
            implode(', ', array_map($this->quote(...), $columns)),
            implode(', ', array_map(static fn (string $c): string => ":$c", $columns)),
        );
        if ($this === self::MySql) {
            // VALUES() is deprecated in MySQL 8 but is the only form MariaDB shares with it.
            return $sql . ' ON DUPLICATE KEY UPDATE '
                . implode(', ', array_map(fn (string $c): string => "{$this->quote($c)} = VALUES({$this->quote($c)})", $update));
        }

        return $sql . ' ON CONFLICT (' . implode(', ', array_map($this->quote(...), $keys)) . ') DO UPDATE SET '
            . implode(', ', array_map(fn (string $c): string => "{$this->quote($c)} = excluded.{$this->quote($c)}", $update));
    }
}
