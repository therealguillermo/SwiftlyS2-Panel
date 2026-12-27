<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\Db\{Connection, PanelTables};
use App\Core\Support\Time;

defined('SP_ROOT') || exit;

/** sp_settings: JSON values by scope ('core' or a module id), read once per scope and request. */
final class Settings
{
    /** @var array<string, array<string, mixed>> */
    private array $scopes = [];

    public function __construct(private readonly Connection $db, private readonly PanelTables $tables)
    {
    }

    public function get(string $scope, string $key, mixed $default = null): mixed
    {
        return $this->all($scope)[$key] ?? $default;
    }

    public function string(string $scope, string $key, string $default = ''): string
    {
        $value = $this->get($scope, $key);

        return is_scalar($value) ? (string) $value : $default;
    }

    /** @return array<string, mixed> */
    public function all(string $scope): array
    {
        if (!isset($this->scopes[$scope])) {
            $table = $this->db->quote($this->tables->name('settings'));
            $values = [];
            foreach ($this->db->all("SELECT setting_key, value FROM $table WHERE scope = :scope", ['scope' => $scope]) as $row) {
                $values[(string) $row['setting_key']] = json_decode((string) $row['value'], true);
            }
            $this->scopes[$scope] = $values;
        }

        return $this->scopes[$scope];
    }

    public function set(string $scope, string $key, mixed $value): void
    {
        $this->db->upsert($this->tables->name('settings'), [
            'scope' => $scope,
            'setting_key' => $key,
            'value' => json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'updated_at' => Time::now(),
        ], ['scope', 'setting_key']);
        unset($this->scopes[$scope]);
    }
}
