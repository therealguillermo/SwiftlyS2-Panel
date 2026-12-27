<?php

declare(strict_types=1);

namespace App\Core;

defined('SP_ROOT') || exit;

/** config/config.php: what the panel must know before it has a database. Everything else is in sp_settings. */
final readonly class Config
{
    /** @param array<string, mixed> $values */
    public function __construct(private array $values)
    {
    }

    /** Null when the panel is not installed yet. */
    public static function load(string $file): ?self
    {
        if (!is_file($file)) {
            return null;
        }
        $values = require $file;

        return is_array($values) ? new self($values) : null;
    }

    /** Reads a dotted path: get('app.url'). */
    public function get(string $path, mixed $default = null): mixed
    {
        $value = $this->values;
        foreach (explode('.', $path) as $key) {
            if (!is_array($value) || !array_key_exists($key, $value)) {
                return $default;
            }
            $value = $value[$key];
        }

        return $value;
    }

    public function string(string $path, string $default = ''): string
    {
        $value = $this->get($path);

        return is_scalar($value) ? (string) $value : $default;
    }

    public function bool(string $path, bool $default = false): bool
    {
        $value = $this->get($path);

        return is_bool($value) ? $value : $default;
    }
}
