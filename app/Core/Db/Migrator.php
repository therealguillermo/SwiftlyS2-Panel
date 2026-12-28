<?php

declare(strict_types=1);

namespace App\Core\Db;

use App\Core\Support\Time;
use Closure;
use RuntimeException;

defined('SP_ROOT') || exit;

/**
 * Runs the panel's own migrations, per module, recorded in sp_migrations. A file is <number>_<name>.php and returns
 * a closure that takes a Schema. Never edit one that has shipped: databases that recorded it skip it.
 */
final readonly class Migrator
{
    public const string CORE = 'core';

    public function __construct(private Connection $db, private PanelTables $tables, private string $lockFile)
    {
    }

    /**
     * @return list<string> what ran
     */
    public function migrate(string $module, string $folder): array
    {
        if ($this->pending($module, $folder) === []) {
            return [];
        }
        $lock = fopen($this->lockFile, 'c');
        if ($lock === false || !flock($lock, LOCK_EX)) {
            throw new RuntimeException('storage/locks is not writable, so the database cannot be updated.');
        }
        try {
            $schema = new Schema($this->db, $this->tables);
            $schema->create('migrations', ['module' => 'string:48', 'version' => 'string:32', 'applied_at' => 'datetime'], ['module', 'version']);
            $ran = [];
            // Read again under the lock: another request may have run them while this one waited.
            foreach ($this->pending($module, $folder) as $version => $file) {
                $migration = require $file;
                if (!$migration instanceof Closure) {
                    throw new RuntimeException("$file does not return a migration.");
                }
                $migration($schema);
                // Recorded after it succeeded, never before.
                $this->db->insert(
                    $this->tables->name('migrations'),
                    ['module' => $module, 'version' => (string) $version, 'applied_at' => Time::now()],
                );
                $ran[] = (string) $version;
            }

            return $ran;
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    /** @return array<array-key, string> version => file, oldest first */
    public function pending(string $module, string $folder): array
    {
        $files = [];
        foreach (glob($folder . '/*.php') ?: [] as $file) {
            if (preg_match('/^(\d{4})_[a-z0-9_]+\.php$/D', basename($file), $m)) {
                $files["v$m[1]"] = $file;
            }
        }
        ksort($files);
        if ($files === []) {
            return [];
        }
        $ledger = $this->tables->name('migrations');
        $probe = (new SchemaProbe())->table($this->db, $ledger, ['module', 'version']);
        if ($probe === ProbeResult::Unknown) {
            $this->db->value('SELECT 1'); // reports the outage, rather than taking it for an empty ledger
        }
        $done = $probe !== ProbeResult::Ready ? [] : array_column(
            $this->db->all("SELECT version FROM {$this->db->quote($ledger)} WHERE module = :module", ['module' => $module]),
            'version',
        );

        return array_diff_key($files, array_flip(array_map(strval(...), $done)));
    }
}
