<?php

declare(strict_types=1);

namespace App\Core\Db;

use App\Core\I18n\Refusal;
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
            $value = self::parseUri($value);
        }
        $text = static fn (string ...$keys): string => self::first($value, $keys);
        $dialect = Dialect::fromDriver($text('driver') ?: 'mysql');

        return new self(
            $dialect,
            $text('host') ?: 'localhost',
            (int) $text('port') ?: ($dialect === Dialect::PostgreSql ? 5432 : 3306),
            $text('database'),
            $text('user', 'username'),
            $text('pass', 'password'),
        );
    }

    /**
     * Splits a URI where SwiftlyS2's DatabaseConnectionManager does: credentials end at the last @, and nothing is
     * URL-decoded, so a password with @, / or % means the same here as on the game server.
     *
     * @return array<string, string>
     */
    private static function parseUri(#[SensitiveParameter] string $uri): array
    {
        if (preg_match('#^sqlite://(.+)$#Ds', $uri, $m)) {
            return ['driver' => 'sqlite', 'database' => $m[1]];
        }
        if (!preg_match('#^([a-z0-9]+)://(?:([^:]*)(?::(.*))?@)?([^@/:]+)(?::(\d+))?/(.+)$#Ds', $uri, $m, PREG_UNMATCHED_AS_NULL)) {
            throw new Refusal('install.no.uri');
        }

        return [
            'driver' => (string) $m[1],
            'user' => (string) $m[2],
            'pass' => (string) $m[3],
            'host' => (string) $m[4],
            'port' => (string) $m[5],
            'database' => (string) $m[6],
        ];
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
