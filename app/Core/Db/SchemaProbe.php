<?php

declare(strict_types=1);

namespace App\Core\Db;

defined('SP_ROOT') || exit;

/**
 * Finds out what a plugin's database holds, without DDL rights and without changing anything.
 * The plugins own their tables; the panel only ever adapts to them.
 */
final class SchemaProbe
{
    /**
     * Names the columns, so one that a restricted user's migration never added is noticed too.
     *
     * @param non-empty-list<string> $columns
     */
    public function table(Connection $db, string $table, array $columns): ProbeResult
    {
        // Qualified, because SQLite reads an unknown "name" on its own as a string and would find every column.
        $list = implode(', ', array_map(static fn (string $c): string => 't.' . $db->quote($c), $columns));
        try {
            $db->all("SELECT $list FROM {$db->quote($table)} t WHERE 1 = 0");

            return ProbeResult::Ready;
        } catch (DbException) {
            return $this->answers($db) ? ProbeResult::Unusable : ProbeResult::Unknown;
        }
    }

    /**
     * Whether a FluentMigrator ledger holds this exact migration.
     *
     * Never "the highest version is at least N": plugins that share a database share the VersionInfo ledger, and
     * Admins' numbers (20270214103911) are far above Cookies' (1762471031), so one would vouch for the other.
     */
    public function migration(Connection $db, string $ledger, int $version): ProbeResult
    {
        // FluentMigrator's own name for the column, then WeaponSkins'. PostgreSQL tells them apart.
        foreach (['Version', 'version'] as $column) {
            try {
                $found = $db->value(
                    "SELECT COUNT(*) FROM {$db->quote($ledger)} l WHERE l.{$db->quote($column)} = :version",
                    ['version' => $version],
                );

                return (int) $found > 0 ? ProbeResult::Ready : ProbeResult::Unusable;
            } catch (DbException) {
                continue;
            }
        }

        return $this->answers($db) ? ProbeResult::Unusable : ProbeResult::Unknown;
    }

    private function answers(Connection $db): bool
    {
        try {
            $db->value('SELECT 1');

            return true;
        } catch (DbException) {
            return false;
        }
    }
}
