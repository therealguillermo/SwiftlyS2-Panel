<?php

declare(strict_types=1);

namespace App\Core\Module;

use App\Core\I18n\Phrase;

defined('SP_ROOT') || exit;

/**
 * module.json (POC §6.1), checked when read: a module is listed, and can be refused, before any of its PHP runs.
 * Its name, description, labels and help are translation keys or plain text.
 */
final readonly class Manifest
{
    /**
     * @param array<string, string> $requires 'panel' and 'php' constraints
     * @param list<string> $requiredModules
     * @param list<string> $requiredServices what some other module must provide, such as credits
     * @param list<string> $provides the services this module registers; only one enabled module may provide each
     * @param array{name: string, ledger: ?string, minVersion: ?int, tables: array<string, non-empty-list<string>>}|null $plugin
     * @param array<string, array{default: string, label: string}> $connections
     * @param array<string, string> $permissions key => what it allows
     * @param array<string, array{type: string, default: mixed, pattern: ?string, label: string, help: string}> $settings
     * @param list<array{area: string, label: string, route: string, icon: string, weight: int, permission: ?string}> $nav
     */
    private function __construct(
        public string $id,
        public string $name,
        public string $version,
        public string $description,
        public string $icon,
        public string $path,
        public array $requires,
        public array $requiredModules,
        public array $requiredServices,
        public array $provides,
        public ?array $plugin,
        public array $connections,
        public array $permissions,
        public array $settings,
        public array $nav,
        public string $entry,
    ) {
    }

    /** @throws ManifestException */
    public static function read(string $folder): self
    {
        $json = @file_get_contents("$folder/module.json");
        if ($json === false) {
            throw new ManifestException('module.json is missing or cannot be read.');
        }
        $data = json_decode($json, true);
        if (!is_array($data)) {
            throw new ManifestException('module.json is not valid JSON: ' . json_last_error_msg() . '.');
        }
        $m = new ManifestReader($data);

        $id = $m->string('id');
        if (!preg_match('/^[a-z][a-z0-9]{0,47}$/D', $id) || $id === 'core') {
            throw new ManifestException('"id" must be lowercase letters and digits, starting with a letter.');
        }
        if ($id !== basename($folder)) {
            throw new ManifestException("\"id\" is \"$id\", so the folder must be modules/$id.");
        }
        $entry = $m->string('entry');
        if (!preg_match('/^Modules\\\\([A-Z][A-Za-z0-9]*)\\\\Module$/D', $entry, $match) || strtolower($match[1]) !== $id) {
            throw new ManifestException("\"entry\" must be Modules\\<Name>\\Module, where <Name> is \"$id\" in any capitals.");
        }

        $permissions = $m->strings('permissions');
        foreach (array_keys($permissions) as $permission) {
            // One prefix per module, so a wildcard such as ranks.* covers exactly that module.
            if (!str_starts_with($permission, "$id.")) {
                throw new ManifestException("The permission \"$permission\" must start with \"$id.\".");
            }
        }
        $requires = $m->map('requires');

        return new self(
            $id,
            $m->string('name'),
            $m->string('version'),
            $m->string('description', ''),
            $m->string('icon', 'puzzle-fill'),
            $folder,
            array_filter(['panel' => $requires['panel'] ?? null, 'php' => $requires['php'] ?? null], is_string(...)),
            ManifestReader::names($requires['modules'] ?? [], 'requires.modules'),
            ManifestReader::names($requires['services'] ?? [], 'requires.services'),
            ManifestReader::names($data['provides'] ?? [], 'provides'),
            $m->plugin(),
            $m->connections(),
            $permissions,
            $m->settings(),
            $m->nav(),
            $entry,
        );
    }

    /**
     * Why this panel cannot run the module, or null.
     *
     * @param list<string> $enabledModules
     */
    public function unmet(array $enabledModules, string $panel = SP_VERSION, string $php = PHP_VERSION): ?Phrase
    {
        foreach (['panel' => $panel, 'php' => $php] as $what => $have) {
            $want = $this->requires[$what] ?? null;
            if ($want === null) {
                continue;
            }
            if (!preg_match('/^>=\s*(\d+(?:\.\d+)*)$/D', $want, $m)) {
                return new Phrase('modules.no.requirement', ['what' => $what, 'want' => $want]);
            }
            if (version_compare($have, $m[1], '<')) {
                return new Phrase("modules.no.$what", ['want' => $m[1], 'have' => $have]);
            }
        }
        $missing = array_diff($this->requiredModules, $enabledModules);

        return $missing === [] ? null : new Phrase('modules.no.modules', ['modules' => array_values($missing)]);
    }
}
