<?php

declare(strict_types=1);

namespace App\Core\Module;

use App\Core\Db\{Connection, ConnectionManager};
use App\Core\I18n\Phrase;
use App\Core\Settings;
use App\Core\Support\Jsonc;
use InvalidArgumentException;

defined('SP_ROOT') || exit;

/** A module's settings, with the manifest's defaults, and the connections and table names that follow from them. */
final readonly class ModuleSettings
{
    public function __construct(private Manifest $manifest, private Settings $settings, private ConnectionManager $connections)
    {
    }

    public function get(string $key): mixed
    {
        $spec = $this->manifest->settings[$key] ?? throw new InvalidArgumentException("{$this->manifest->id} has no setting $key.");

        return $this->settings->get($this->manifest->id, $key, $spec['default']);
    }

    public function string(string $key): string
    {
        $value = $this->get($key);

        return is_scalar($value) ? (string) $value : '';
    }

    public function int(string $key): int
    {
        $value = $this->get($key);

        return is_numeric($value) ? (int) $value : 0;
    }

    /**
     * @param array<string, mixed> $values
     * @return array<string, Phrase> key => why it was refused; nothing is saved unless this is empty
     */
    public function save(array $values): array
    {
        $errors = [];
        $clean = [];
        foreach ($values as $key => $value) {
            $spec = $this->manifest->settings[$key] ?? null;
            $typed = $spec === null ? null : match ($spec['type']) {
                'int' => filter_var($value, FILTER_VALIDATE_INT, FILTER_NULL_ON_FAILURE),
                'bool' => filter_var($value, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE),
                'json' => is_string($value) ? self::json($value) : $value,
                default => is_string($value) ? $value : null,
            };
            if ($spec === null || $typed === null) {
                $errors[$key] = new Phrase('modules.value.type');
            } elseif ($spec['pattern'] !== null && is_scalar($typed) && !preg_match(ManifestReader::regex($spec['pattern']), (string) $typed)) {
                $errors[$key] = new Phrase('modules.value.pattern', ['pattern' => $spec['pattern']]);
            } else {
                $clean[$key] = $typed;
            }
        }
        if ($errors === []) {
            foreach ($clean as $key => $value) {
                $this->settings->set($this->manifest->id, $key, $value);
            }
        }

        return $errors;
    }

    /** Plain JSON, or a plugin's .jsonc file pasted with its comments. An emptied field is an empty list. */
    private static function json(string $value): mixed
    {
        if (trim($value) === '') {
            return [];
        }
        try {
            return json_decode($value, true) ?? Jsonc::decode($value);
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    /** The configured name for one of the manifest's connections. */
    public function connectionName(string $connection): string
    {
        $spec = $this->manifest->connections[$connection] ?? throw new InvalidArgumentException("{$this->manifest->id} declares no connection $connection.");

        return $this->settings->string($this->manifest->id, "connection.$connection", $spec['default']);
    }

    public function connection(string $connection): Connection
    {
        return $this->connections->get($this->connectionName($connection));
    }

    public function connectionNamed(string $name): Connection
    {
        return $this->connections->get($name);
    }

    /**
     * '{affix:ranks_players}' with the operator's tablePrefix and tableSuffix, exactly as Ranks' TableNames.Resolve
     * builds it: 'awp', 'awp_' and '_awp' give one name, and a name over 63 characters ends in a hash.
     */
    public function table(string $name): string
    {
        if (!preg_match('/^\{affix:([A-Za-z0-9_]+)\}$/D', $name, $m)) {
            return $name;
        }
        $affix = fn (string $key): string => isset($this->manifest->settings[$key]) ? trim($this->string($key)) : '';

        return self::affixed($m[1], $affix('tablePrefix'), $affix('tableSuffix'));
    }

    public static function affixed(string $name, string $prefix, string $suffix): string
    {
        [$prefix, $suffix] = [trim($prefix), trim($suffix)];
        $full = ($prefix === '' ? '' : trim($prefix, '_') . '_') . $name . ($suffix === '' ? '' : '_' . trim($suffix, '_'));

        return strlen($full) <= 63 ? $full : substr($full, 0, 54) . '_' . substr(hash('sha256', $full), 0, 8);
    }
}
