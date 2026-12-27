<?php

declare(strict_types=1);

namespace App\Core\Db;

use InvalidArgumentException;
use PDO;
use SensitiveParameter;

defined('SP_ROOT') || exit;

/** Where a database is, read from the URI or the object form that SwiftlyS2's database.jsonc uses. */
final readonly class ConnectionInfo
{
    public function __construct(
        public Dialect $dialect,
        public string $host,
        public int $port,
        public string $database,
        public string $user,
        #[SensitiveParameter] private string $password,
    ) {
    }

    /** @param string|array<array-key, mixed> $value */
    public static function parse(#[SensitiveParameter] string|array $value): self
    {
        if (is_string($value)) {
            if (preg_match('#^sqlite3?://(.+)$#i', $value, $m)) {
                return new self(Dialect::Sqlite, '', 0, $m[1], '', '');
            }
            $uri = parse_url($value);
            if ($uri === false || !isset($uri['scheme'], $uri['host'])) {
                throw new InvalidArgumentException('A connection must look like mysql://user:password@host:3306/database.');
            }
            $value = [
                'driver' => $uri['scheme'],
                'host' => $uri['host'],
                'port' => $uri['port'] ?? 0,
                'database' => rawurldecode(ltrim($uri['path'] ?? '', '/')),
                'user' => rawurldecode($uri['user'] ?? ''),
                'pass' => rawurldecode($uri['pass'] ?? ''),
            ];
        }
        $text = static fn (string ...$keys): string => self::first($value, $keys);
        $dialect = Dialect::fromDriver($text('driver'));

        return new self(
            $dialect,
            $text('host'),
            (int) $text('port') ?: ($dialect === Dialect::PostgreSql ? 5432 : 3306),
            $text('database'),
            $text('user', 'username'),
            $text('pass', 'password'),
        );
    }

    /**
     * @param array<array-key, mixed> $value
     * @param array<array-key, string> $keys
     */
    private static function first(array $value, array $keys): string
    {
        foreach ($keys as $key) {
            if (isset($value[$key]) && is_scalar($value[$key])) {
                return (string) $value[$key];
            }
        }

        return '';
    }

    public function open(): PDO
    {
        $dsn = match ($this->dialect) {
            // utf8mb4: player names hold emoji (POC §7.1)
            Dialect::MySql => "mysql:host={$this->host};port={$this->port};dbname={$this->database};charset=utf8mb4",
            Dialect::PostgreSql => "pgsql:host={$this->host};port={$this->port};dbname={$this->database};connect_timeout=5",
            Dialect::Sqlite => "sqlite:{$this->database}",
        };

        return new PDO($dsn, $this->user, $this->password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_TIMEOUT => 5,
        ]);
    }
}
