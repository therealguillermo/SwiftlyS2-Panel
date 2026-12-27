<?php

declare(strict_types=1);

namespace App\Core\Db;

use App\Core\Config;

defined('SP_ROOT') || exit;

/** The named connections of config/config.php, opened on first use. */
final class ConnectionManager
{
    public const string PANEL = 'panel';

    /** @var array<string, Connection> */
    private array $open = [];

    public function __construct(private readonly Config $config)
    {
    }

    /** @return list<string> */
    public function names(): array
    {
        $all = $this->config->get('connections', []);

        return is_array($all) ? array_map(strval(...), array_keys($all)) : [];
    }

    /** A name that is not configured falls back to the default connection, as SwiftlyS2 does. */
    public function get(string $name): Connection
    {
        if (!in_array($name, $this->names(), true)) {
            $name = $this->config->string('default_connection', 'default');
        }
        if (!isset($this->open[$name])) {
            $value = $this->config->get('connections')[$name] ?? '';
            $this->open[$name] = new Connection($name, ConnectionInfo::parse(is_array($value) ? $value : (string) $value));
        }

        return $this->open[$name];
    }

    /** The panel's own sp_* tables. */
    public function panel(): Connection
    {
        return $this->get(self::PANEL);
    }
}
