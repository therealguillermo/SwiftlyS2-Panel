<?php

declare(strict_types=1);

namespace App\Core\Module;

defined('SP_ROOT') || exit;

/** Reads module.json values, naming the key that is wrong. */
final readonly class ManifestReader
{
    private const array SETTING_TYPES = ['string', 'int', 'bool', 'json'];

    /** @param array<array-key, mixed> $data */
    public function __construct(private array $data)
    {
    }

    public function string(string $key, ?string $default = null): string
    {
        $value = $this->data[$key] ?? $default;
        if (!is_string($value) || ($value === '' && $default === null)) {
            throw new ManifestException("\"$key\" must be text.");
        }

        return $value;
    }

    /** @return array<string, mixed> */
    public function map(string $key): array
    {
        $value = $this->data[$key] ?? [];
        if (!is_array($value) || ($value !== [] && array_is_list($value))) {
            throw new ManifestException("\"$key\" must be an object.");
        }
        /** @var array<string, mixed> $value */
        return $value;
    }

    /** @return array<string, string> */
    public function strings(string $key): array
    {
        $out = [];
        foreach ($this->map($key) as $name => $value) {
            if (!is_string($value)) {
                throw new ManifestException("\"$key.$name\" must be text.");
            }
            $out[$name] = $value;
        }

        return $out;
    }

    /** @return list<string> */
    public static function names(mixed $value, string $key): array
    {
        if (!is_array($value) || !array_is_list($value)) {
            throw new ManifestException("\"$key\" must be a list of names.");
        }
        $names = array_filter($value, static fn (mixed $n): bool => is_string($n) && preg_match('/^[a-z][a-z0-9]*$/D', $n) === 1);

        return $names === $value ? $value : throw new ManifestException("\"$key\" must be a list of names in lowercase letters and digits.");
    }

    /** @return array{name: string, ledger: ?string, minVersion: ?int, tables: array<string, non-empty-list<string>>}|null */
    public function plugin(): ?array
    {
        $plugin = $this->map('plugin');
        if ($plugin === []) {
            return null;
        }
        $tables = [];
        foreach ((new self($plugin))->map('tables') as $table => $columns) {
            $columns = is_array($columns) ? array_values(array_filter($columns, is_string(...))) : [];
            if ($columns === []) {
                throw new ManifestException("\"plugin.tables.$table\" must list the columns the module reads.");
            }
            $tables[$table] = $columns;
        }
        [$name, $ledger, $version] = [$plugin['name'] ?? null, $plugin['ledger'] ?? null, $plugin['minVersion'] ?? null];
        if (!is_string($name) || ($ledger !== null && !is_string($ledger)) || ($version !== null && !is_int($version))) {
            throw new ManifestException('"plugin" needs a "name"; "ledger" is a table name and "minVersion" a number.');
        }

        return ['name' => $name, 'ledger' => $ledger, 'minVersion' => $version, 'tables' => $tables];
    }

    /** @return array<string, array{default: string, label: string}> */
    public function connections(): array
    {
        $out = [];
        foreach ($this->map('connections') as $name => $c) {
            $default = is_array($c) ? ($c['default'] ?? 'default') : null;
            if (!is_array($c) || !is_string($default)) {
                throw new ManifestException("\"connections.$name\" must be an object with a \"default\" connection name.");
            }
            $out[$name] = ['default' => $default, 'label' => is_string($c['label'] ?? null) ? $c['label'] : $name];
        }

        return $out;
    }

    /** @return array<string, array{type: string, default: mixed, pattern: ?string, label: string, help: string}> */
    public function settings(): array
    {
        $out = [];
        foreach ($this->map('settings') as $name => $s) {
            if (!is_array($s) || !in_array($s['type'] ?? null, self::SETTING_TYPES, true)) {
                throw new ManifestException("\"settings.$name.type\" must be one of " . implode(', ', self::SETTING_TYPES) . '.');
            }
            $pattern = $s['pattern'] ?? null;
            if ($pattern !== null && (!is_string($pattern) || @preg_match(self::regex($pattern), '') === false)) {
                throw new ManifestException("\"settings.$name.pattern\" is not a valid pattern.");
            }
            $out[$name] = [
                'type' => $s['type'],
                'default' => $s['default'] ?? null,
                'pattern' => $pattern,
                'label' => is_string($s['label'] ?? null) ? $s['label'] : $name,
                'help' => is_string($s['help'] ?? null) ? $s['help'] : '',
            ];
        }

        return $out;
    }

    public static function regex(string $pattern): string
    {
        return '~' . str_replace('~', '\~', $pattern) . '~Du';
    }

    /** @return list<array{area: string, label: string, route: string, icon: string, weight: int, permission: ?string}> */
    public function nav(): array
    {
        $out = [];
        foreach ((array) ($this->data['nav'] ?? []) as $i => $n) {
            if (!is_array($n) || !is_string($n['label'] ?? null) || !is_string($n['route'] ?? null) || !in_array($n['area'] ?? null, ['public', 'admin'], true)) {
                throw new ManifestException("\"nav[$i]\" needs an \"area\" (public or admin), a \"label\" and a \"route\".");
            }
            $out[] = [
                'area' => $n['area'],
                'label' => $n['label'],
                'route' => $n['route'],
                'icon' => is_string($n['icon'] ?? null) ? $n['icon'] : 'circle',
                'weight' => is_int($n['weight'] ?? null) ? $n['weight'] : 100,
                'permission' => is_string($n['permission'] ?? null) ? $n['permission'] : null,
            ];
        }

        return $out;
    }
}
