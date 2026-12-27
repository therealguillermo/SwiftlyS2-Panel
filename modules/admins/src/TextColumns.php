<?php

declare(strict_types=1);

namespace Modules\Admins;

use App\Core\Db\{Connection, Dialect, ProbeResult, SchemaProbe};

defined('SP_ROOT') || exit;

/**
 * What the names and reasons of bans, comms and exclusions can hold. Admins made these columns utf8mb3 in MySQL and
 * MariaDB, which refuse emoji, and changed them to utf8mb4 with its migration 20270219000000.
 */
final readonly class TextColumns
{
    private const int UTF8MB4 = 20270219000000;
    private const string EMOJI = '/[\x{10000}-\x{10FFFF}]/u';

    public function __construct(private Connection $db)
    {
    }

    public function canHold(string $text): bool
    {
        return preg_match(self::EMOJI, $text) === 0 || $this->takeEmoji();
    }

    /** A name as it can be stored, without the emoji where it must be. */
    public function name(string $name, int $length): string
    {
        $name = $this->canHold($name) ? $name : trim((string) preg_replace(self::EMOJI, '', $name));

        return mb_substr($name, 0, $length);
    }

    private function takeEmoji(): bool
    {
        return $this->db->dialect() !== Dialect::MySql || (new SchemaProbe())->migration($this->db, 'VersionInfo', self::UTF8MB4) === ProbeResult::Ready;
    }
}
