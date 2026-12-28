<?php

declare(strict_types=1);

namespace Modules\Shop;

use App\Core\Db\{Connection, DbException, Dialect};
use App\Core\Module\ModuleSettings;
use Closure;
use RuntimeException;
use stdClass;

defined('SP_ROOT') || exit;

/**
 * PlayerCookies: one JSON object per player that every plugin shares. It is changed as the Cookies README asks of a
 * website: lock the row, merge, update. What the panel does not understand it never writes back.
 */
final readonly class Cookies
{
    public function __construct(private ModuleSettings $settings)
    {
    }

    /** @return array<array-key, mixed> */
    public function read(string $steamId): array
    {
        return self::decode((string) ($this->db()->one($this->select(), ['id' => (int) $steamId])['Data'] ?? ''));
    }

    /** @param Closure(array<array-key, mixed>): array<array-key, mixed> $change gets the row as it is now; may be called again */
    public function change(string $steamId, Closure $change): void
    {
        try {
            $this->write($steamId, $change);
        } catch (DbException) {
            // The game made the row meanwhile, or the two locked each other out: again, on what is there now.
            $this->write($steamId, $change);
        }
    }

    /** @param Closure(array<array-key, mixed>): array<array-key, mixed> $change */
    private function write(string $steamId, Closure $change): void
    {
        $exists = $this->db()->transaction(function (Connection $db) use ($steamId, $change): bool {
            $row = $db->lock($this->select(), ['id' => (int) $steamId]);
            if ($row === null) {
                return false;
            }
            $db->execute(
                "UPDATE {$db->quote('PlayerCookies')} SET {$db->quote('Data')} = :data WHERE {$db->quote('Id')} = :id",
                ['data' => $this->encode($change(self::decode((string) $row['Data']))), 'id' => (int) $row['Id']],
            );

            return true;
        });
        // After the transaction: MySQL would hold the gap where the row belongs, and two inserts would wait for each other.
        if (!$exists) {
            $this->db()->insert('PlayerCookies', ['SteamId64' => (int) $steamId, 'Data' => $this->encode($change([]))]);
        }
    }

    /** The lowest Id, as Cookies reads it: older versions could leave a player with two rows. */
    private function select(): string
    {
        $q = $this->db()->quote(...);

        return "SELECT {$q('Id')}, {$q('Data')} FROM {$q('PlayerCookies')} WHERE {$q('SteamId64')} = :id ORDER BY {$q('Id')} LIMIT 1";
    }

    /** @return array<array-key, mixed> with objects as objects, so an empty one stays one */
    private static function decode(string $json): array
    {
        // PostgreSQL pads the column with spaces.
        $json = rtrim($json);
        if ($json === '') {
            return [];
        }
        $data = json_decode($json);
        // A number too large for PHP would come back rounded.
        if (!$data instanceof stdClass || $data != json_decode($json, flags: JSON_BIGINT_AS_STRING)) {
            throw new RuntimeException('This player\'s row in PlayerCookies is not JSON that the panel can keep intact.');
        }

        return (array) $data;
    }

    /** @param array<array-key, mixed> $data */
    private function encode(array $data): string
    {
        $json = json_encode((object) $data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
        $fits = match ($this->db()->dialect()) {
            Dialect::MySql => strlen($json) <= 65_535,
            Dialect::PostgreSql => mb_strlen($json) <= 16_384,
            Dialect::Sqlite => true,
        };

        return $fits ? $json : throw new RuntimeException('This player\'s row in PlayerCookies is full.');
    }

    private function db(): Connection
    {
        return $this->settings->connection('cookies');
    }
}
