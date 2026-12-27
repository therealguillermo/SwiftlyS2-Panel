<?php

declare(strict_types=1);

namespace App\Core\Module;

use App\Core\Container;
use App\Core\Db\{Connection, ConnectionManager, DbException, Migrator, PanelTables, ProbeResult, SchemaProbe};
use App\Core\Http\Router;
use App\Core\I18n\Translator;
use App\Core\Settings;
use App\Core\Support\{Log, Time};
use App\Core\View\Engine;
use LogicException;
use Throwable;

defined('SP_ROOT') || exit;

/** Finds the folders in modules/, runs the enabled ones, and keeps a broken one from taking the panel down. */
final class ModuleManager
{
    /** @var array<string, Manifest>|null */
    private ?array $manifests = null;

    /** @var array<string, string> folder => why its module.json was refused */
    private array $invalid = [];

    /** @var array<string, ModuleInterface> */
    private array $running = [];

    /** @var array<string, string> id => why an enabled module is not running */
    private array $failed = [];

    /** @var list<string>|null */
    private ?array $enabled = null;

    public function __construct(
        private readonly string $folder,
        private readonly Connection $db,
        private readonly PanelTables $tables,
        private readonly Settings $settings,
        private readonly ConnectionManager $connections,
        private readonly Migrator $migrator,
        private readonly Hooks $hooks,
        private readonly Engine $views,
        private readonly Translator $translator,
        private readonly Log $log,
    ) {
    }

    /** @return array<string, Manifest> */
    public function all(): array
    {
        if ($this->manifests === null) {
            $this->manifests = [];
            foreach (glob($this->folder . '/*', GLOB_ONLYDIR) ?: [] as $folder) {
                try {
                    $manifest = Manifest::read($folder);
                    $this->manifests[$manifest->id] = $manifest;
                } catch (ManifestException $e) {
                    $this->invalid[basename($folder)] = $e->getMessage();
                }
            }
        }

        return $this->manifests;
    }

    /** @return array<string, string> folder => why it cannot be used */
    public function invalid(): array
    {
        $this->all();

        return $this->invalid;
    }

    /** @return array<string, string> */
    public function failed(): array
    {
        return $this->failed;
    }

    /** @return list<string> ids switched on in sp_modules */
    public function enabledIds(): array
    {
        return $this->enabled ??= array_map(strval(...), array_column(
            $this->db->all("SELECT id FROM {$this->table()} WHERE enabled = 1 ORDER BY id"),
            'id',
        ));
    }

    public function isRunning(string $id): bool
    {
        return isset($this->running[$id]);
    }

    /** @return array<string, Manifest> */
    public function runningManifests(): array
    {
        return array_intersect_key($this->all(), $this->running);
    }

    public function settings(string $id): ModuleSettings
    {
        $manifest = $this->all()[$id] ?? throw new LogicException("There is no module $id.");

        return new ModuleSettings($manifest, $this->settings, $this->connections);
    }

    /** Registers every enabled module. A module that fails is logged and left out. */
    public function boot(Container $container, Router $router): void
    {
        $enabled = $this->enabledIds();
        foreach ($enabled as $id) {
            $manifest = $this->all()[$id] ?? null;
            if ($manifest === null) {
                $this->failed[$id] = $this->invalid[$id] ?? 'Its folder is gone from modules/.';
                continue;
            }
            $unmet = $this->unmet($manifest);
            if ($unmet !== null) {
                $this->failed[$id] = $unmet;
                continue;
            }
            try {
                $this->migrator->migrate($id, "$manifest->path/migrations");
                $module = $this->instantiate($manifest);
                $this->views->addNamespace($id, "$manifest->path/views");
                $this->translator->addFolder("$manifest->path/lang");
                $this->hooks->actAs($id);
                $module->register($container);
                $module->routes($router);
                $module->hooks($this->hooks);
                $this->running[$id] = $module;
            } catch (Throwable $e) {
                $this->log->error("module $id", $e);
                $this->failed[$id] = 'It failed to start. The reason is in storage/logs.';
            } finally {
                $this->hooks->actAs(Migrator::CORE);
            }
        }
    }

    /** The checks of POC §6.4: connection, tables with their columns, ledger, then the module's own. */
    public function health(string $id): Health
    {
        $manifest = $this->all()[$id] ?? null;
        $health = new Health($manifest === null ? null : $this->settings($id));
        if ($manifest === null) {
            $health->fail($this->invalid[$id] ?? 'Its folder is gone from modules/.');

            return $health;
        }
        $unmet = $this->unmet($manifest);
        if ($unmet !== null) {
            $health->fail($unmet);
        }
        if (isset($this->failed[$id]) && $this->failed[$id] !== $unmet) {
            $health->fail($this->failed[$id]);
        }
        if ($manifest->plugin !== null && $this->connects($manifest, $health)) {
            $this->probePlugin($manifest, $health);
        }
        try {
            $module = $this->running[$id] ?? ($health->status() === 'fail' ? null : $this->instantiate($manifest));
            $module?->health($health);
        } catch (Throwable $e) {
            $this->log->error("module $id", $e);
            $health->fail('Its own check failed. The reason is in storage/logs.');
        }

        return $health;
    }

    /** Why it cannot run next to the modules that are enabled, or null. */
    private function unmet(Manifest $manifest): ?string
    {
        $unmet = $manifest->unmet($this->enabledIds());
        if ($unmet !== null) {
            return $unmet;
        }
        foreach ($manifest->provides as $service) {
            $other = array_diff_key($this->providers($service, true), [$manifest->id => 1]);
            if ($other !== []) {
                // Two at once would leave it to chance which plugin's credits are spent.
                return reset($other) . " already provides $service. Disable that first.";
            }
        }
        foreach ($manifest->requiredServices as $service) {
            if ($this->providers($service, true) === []) {
                $known = $this->providers($service, false);

                return "It needs a module that provides $service. " . ($known === [] ? 'None is installed.' : 'Enable one first: ' . implode(' or ', $known) . '.');
            }
        }

        return null;
    }

    /** @return array<string, string> id => name of the modules that provide it */
    private function providers(string $service, bool $isEnabled): array
    {
        $found = array_filter($this->all(), fn (Manifest $m): bool => in_array($service, $m->provides, true) && (!$isEnabled || in_array($m->id, $this->enabledIds(), true)));

        return array_map(static fn (Manifest $m): string => $m->name, $found);
    }

    private function connects(Manifest $manifest, Health $health): bool
    {
        $ok = true;
        foreach (array_keys($manifest->connections) as $key) {
            $settings = $this->settings($manifest->id);
            $name = $settings->connectionName($key);
            try {
                $settings->connection($key)->value('SELECT 1');
                $health->ok("Connection $name opens.");
            } catch (Throwable $e) {
                $this->log->error("module $manifest->id", $e);
                $health->fail("Connection $name does not open. The reason is in storage/logs.");
                $ok = false;
            }
        }

        return $ok;
    }

    private function probePlugin(Manifest $manifest, Health $health): void
    {
        $plugin = $manifest->plugin;
        $first = array_key_first($manifest->connections);
        if ($plugin === null || $first === null) {
            return;
        }
        $settings = $this->settings($manifest->id);
        $db = $settings->connection($first);
        $probe = new SchemaProbe();
        foreach ($plugin['tables'] as $table => $columns) {
            $name = $settings->table($table);
            match ($probe->table($db, $name, $columns)) {
                ProbeResult::Ready => $health->ok("Table $name has what the module reads."),
                ProbeResult::Unusable => $health->fail("Table $name, or a column the module reads, is missing. Update {$plugin['name']}, or let this database user read it."),
                ProbeResult::Unknown => $health->fail("Table $name could not be checked: the database stopped answering."),
            };
        }
        if ($plugin['ledger'] !== null && $plugin['minVersion'] !== null) {
            $ledger = $settings->table($plugin['ledger']);
            // Only a warning: the tables were read above, and a restricted user may not see the ledger.
            if ($probe->migration($db, $ledger, $plugin['minVersion']) !== ProbeResult::Ready) {
                $health->warn("$ledger does not list migration {$plugin['minVersion']}, so {$plugin['name']} may be older than the module expects.");
            }
        }
    }

    /** @return ?string why it was refused, or null when it is enabled */
    public function enable(string $id): ?string
    {
        $health = $this->health($id);
        if ($health->status() === 'fail') {
            return implode(' ', $health->problems());
        }
        $this->store($id, true, $this->all()[$id]->version);

        return null;
    }

    /** Removes its pages and menu entries from the next request on. Its data and settings stay. */
    public function disable(string $id): ?string
    {
        // What nobody else would provide once it is off.
        $provides = array_filter($this->all()[$id]->provides ?? [], fn (string $service): bool => array_diff_key($this->providers($service, true), [$id => 1]) === []);
        foreach ($this->enabledIds() as $other) {
            $manifest = $this->all()[$other] ?? null;
            if ($manifest !== null && $other !== $id && (in_array($id, $manifest->requiredModules, true) || array_intersect($provides, $manifest->requiredServices) !== [])) {
                return "$manifest->name needs it. Disable that first.";
            }
        }
        $this->db->execute(
            "UPDATE {$this->table()} SET enabled = 0, updated_at = :now WHERE id = :id",
            ['now' => Time::now(), 'id' => $id],
        );
        $this->enabled = null;

        return null;
    }

    private function store(string $id, bool $enabled, string $version): void
    {
        $now = Time::now();
        $row = ['enabled' => (int) $enabled, 'version' => $version, 'updated_at' => $now];
        $exists = $this->db->one("SELECT id FROM {$this->table()} WHERE id = :id", ['id' => $id]) !== null;
        if ($exists) {
            $this->db->execute("UPDATE {$this->table()} SET enabled = :enabled, version = :version, updated_at = :updated_at WHERE id = :id", $row + ['id' => $id]);
        } else {
            $this->db->insert($this->tables->name('modules'), ['id' => $id, 'installed_at' => $now] + $row);
        }
        $this->enabled = null;
    }

    private function instantiate(Manifest $manifest): ModuleInterface
    {
        $class = $manifest->entry;
        if (!class_exists($class)) {
            throw new LogicException("Module.php does not define $class.");
        }
        $module = new $class();

        return $module instanceof ModuleInterface ? $module : throw new LogicException("$class does not implement ModuleInterface.");
    }

    private function table(): string
    {
        return $this->db->quote($this->tables->name('modules'));
    }
}
