<?php

declare(strict_types=1);

namespace App\Core\Db;

use PDO;
use PDOException;
use PDOStatement;
use Throwable;

defined('SP_ROOT') || exit;

/** One named connection. Values are always bound; rows come back as arrays, BIGINTs as PHP's 64-bit integers. */
final class Connection
{
    /** Each deadlock lets one of those waiting through, so this many can meet. */
    private const int TRIES = 10;

    private ?PDO $pdo = null;

    public function __construct(public readonly string $name, private readonly ConnectionInfo $info)
    {
    }

    public function dialect(): Dialect
    {
        return $this->info->dialect;
    }

    public function quote(string $identifier): string
    {
        return $this->info->dialect->quote($identifier);
    }

    /**
     * @param array<string, scalar|null> $params
     * @return list<array<string, mixed>>
     */
    public function all(string $sql, array $params = []): array
    {
        return $this->guard(function () use ($sql, $params): array {
            /** @var list<array<string, mixed>> */
            return $this->run($sql, $params)->fetchAll();
        });
    }

    /**
     * @param array<string, scalar|null> $params
     * @return array<string, mixed>|null
     */
    public function one(string $sql, array $params = []): ?array
    {
        return $this->guard(function () use ($sql, $params): ?array {
            $statement = $this->run($sql, $params);
            $row = $statement->fetch();
            $statement->closeCursor();

            /** @var array<string, mixed>|null */
            return is_array($row) ? $row : null;
        });
    }

    /** @param array<string, scalar|null> $params */
    public function value(string $sql, array $params = []): mixed
    {
        $row = $this->one($sql, $params);

        return $row === null ? null : reset($row);
    }

    /**
     * As one(), and nobody else changes that row until the transaction ends. SQLite has no such lock: its writers
     * wait for each other as a whole.
     *
     * @param array<string, scalar|null> $params
     * @return array<string, mixed>|null
     */
    public function lock(string $sql, array $params = []): ?array
    {
        return $this->one($sql . ($this->dialect() === Dialect::Sqlite ? '' : ' FOR UPDATE'), $params);
    }

    /**
     * @param array<string, scalar|null> $params
     * @return int affected rows
     */
    public function execute(string $sql, array $params = []): int
    {
        return $this->guard(fn (): int => $this->run($sql, $params)->rowCount());
    }

    /** @param array<string, scalar|null> $row */
    public function insert(string $table, array $row): void
    {
        $columns = array_keys($row);
        $this->execute(sprintf(
            'INSERT INTO %s (%s) VALUES (%s)',
            $this->quote($table),
            implode(', ', array_map($this->quote(...), $columns)),
            implode(', ', array_map(static fn (string $c): string => ":$c", $columns)),
        ), $row);
    }

    /**
     * @param array<string, scalar|null> $row
     * @param list<string> $keys
     */
    public function upsert(string $table, array $row, array $keys): void
    {
        $this->execute($this->dialect()->upsert($table, array_keys($row), $keys), $row);
    }

    public function lastInsertId(): int
    {
        return $this->guard(fn (): int => (int) $this->pdo()->lastInsertId());
    }

    /**
     * @template T
     * @param callable(self): T $work runs again from the start after a deadlock, so it changes nothing but this database
     * @return T
     */
    public function transaction(callable $work): mixed
    {
        for ($try = 1; ; $try++) {
            try {
                return $this->attempt($work);
            } catch (DbException $e) {
                if ($try === self::TRIES || !$e->isDeadlock()) {
                    throw $e;
                }
                usleep(random_int(1_000, 10_000) * $try);
            }
        }
    }

    /**
     * @template T
     * @param callable(self): T $work
     * @return T
     */
    private function attempt(callable $work): mixed
    {
        $this->guard(fn (): bool => $this->pdo()->beginTransaction());
        try {
            $result = $work($this);
            $this->guard(fn (): bool => $this->pdo()->commit());

            return $result;
        } catch (Throwable $e) {
            if ($this->pdo?->inTransaction()) {
                try {
                    $this->pdo->rollBack();
                } catch (PDOException) {
                    // The connection is gone, and the server has rolled back already; report the first error.
                }
            }
            throw $e;
        }
    }

    public function serverVersion(): string
    {
        return $this->guard(fn (): string => (string) $this->pdo()->getAttribute(PDO::ATTR_SERVER_VERSION));
    }

    /** @param array<string, scalar|null> $params */
    private function run(string $sql, array $params): PDOStatement
    {
        $statement = $this->pdo()->prepare($sql);
        foreach ($params as $name => $value) {
            $statement->bindValue(":$name", $value, match (true) {
                is_int($value) => PDO::PARAM_INT,
                is_bool($value) => PDO::PARAM_BOOL,
                $value === null => PDO::PARAM_NULL,
                default => PDO::PARAM_STR,
            });
        }
        $statement->execute();

        return $statement;
    }

    private function pdo(): PDO
    {
        return $this->pdo ??= $this->info->open();
    }

    /**
     * @template T
     * @param callable(): T $work
     * @return T
     */
    private function guard(callable $work): mixed
    {
        try {
            return $work();
        } catch (PDOException $e) {
            throw new DbException($this->name, $e);
        }
    }
}
