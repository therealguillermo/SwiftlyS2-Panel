<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\Access\Roles;
use App\Core\Db\{Connection, ConnectionInfo, DbException, Dialect, Migrator, PanelTables};
use App\Core\Module\Hooks;
use App\Core\Support\{Jsonc, Log, SteamId};
use InvalidArgumentException;
use RuntimeException;

defined('SP_ROOT') || exit;

/** Creates the panel's tables, seeds the roles and writes config/config.php, in that order (POC §16). */
final readonly class Installer
{
    public function __construct(private string $configFile, private string $lockFile, private Log $log)
    {
    }

    public function isInstalled(): bool
    {
        return is_file($this->configFile);
    }

    /** @return list<array{ok: bool, required: bool, what: string}> */
    public function requirements(): array
    {
        $list = [['ok' => version_compare(PHP_VERSION, '8.3.0', '>='), 'required' => true, 'what' => 'PHP 8.3 or later (this is ' . PHP_VERSION . ')']];
        foreach (['pdo', 'mbstring', 'json', 'openssl', 'session'] as $extension) {
            $list[] = ['ok' => extension_loaded($extension), 'required' => true, 'what' => "PHP extension $extension"];
        }
        $drivers = array_filter(['pdo_mysql', 'pdo_pgsql', 'pdo_sqlite'], extension_loaded(...));
        $list[] = ['ok' => $drivers !== [], 'required' => true, 'what' => 'A database driver: pdo_mysql, pdo_pgsql or pdo_sqlite'];
        $list[] = ['ok' => extension_loaded('curl') || (bool) ini_get('allow_url_fopen'), 'required' => true, 'what' => 'PHP extension curl, or allow_url_fopen, to reach Steam'];
        $list[] = ['ok' => is_writable(dirname($this->configFile)), 'required' => true, 'what' => 'config/ is writable'];
        $list[] = ['ok' => is_writable(dirname($this->lockFile)), 'required' => true, 'what' => 'storage/ is writable'];
        $list[] = ['ok' => extension_loaded('intl'), 'required' => false, 'what' => 'PHP extension intl (optional: localised dates)'];

        return $list;
    }

    /**
     * @param array{community: string, url: string, owner: string, database: string, plugins: string, rewrite: bool} $form
     * @throws InvalidArgumentException with a message for the form; nothing is installed then
     */
    public function install(array $form): void
    {
        if ($this->isInstalled()) {
            throw new InvalidArgumentException('The panel is already installed.');
        }
        $community = trim($form['community']);
        if ($community === '' || mb_strlen($community) > 48) {
            throw new InvalidArgumentException('Give the community a name of at most 48 characters.');
        }
        $url = rtrim(trim($form['url']), '/');
        if (!filter_var($url, FILTER_VALIDATE_URL) || !preg_match('#^https?://[^/?\#@]+(/[^?\#]*)?$#D', $url)) {
            throw new InvalidArgumentException('The panel address must look like https://panel.example.com.');
        }
        $owner = SteamId::parse($form['owner']) ?? throw new InvalidArgumentException('The owner must be a SteamID, such as 76561198000000001.');

        [$default, $connections] = $this->pluginConnections($form['plugins']);
        $connections = ['panel' => trim($form['database'])] + $connections;
        $panel = $this->open('panel', $connections['panel']);
        foreach (array_diff_key($connections, ['panel' => true]) as $name => $value) {
            $this->open((string) $name, $value);
        }

        $tables = new PanelTables();
        (new Migrator($panel, $tables, $this->lockFile))->migrate(Migrator::CORE, SP_ROOT . '/app/migrations');
        (new Roles($panel, $tables, new Hooks(static fn () => null), $this->log))->seed($owner);
        (new Settings($panel, $tables))->set('core', 'community', $community);

        // Last, because this file is what makes the panel count as installed.
        $this->write([
            'app' => ['url' => $url, 'rewrite' => $form['rewrite']],
            'table_prefix' => $tables->prefix,
            'default_connection' => $default,
            'connections' => $connections,
        ]);
    }

    /** @return array{string, array<array-key, mixed>} the default connection's name, and all of them */
    private function pluginConnections(string $jsonc): array
    {
        if (trim($jsonc) === '') {
            return ['panel', []];
        }
        $data = Jsonc::decode($jsonc);
        $connections = $data['connections'] ?? null;
        if (!is_array($connections) || $connections === []) {
            throw new InvalidArgumentException('database.jsonc has no "connections".');
        }
        if (isset($connections['panel'])) {
            throw new InvalidArgumentException('"panel" is the panel\'s own connection. Rename that one in the text you pasted.');
        }
        $default = $data['default_connection'] ?? '';

        return [is_string($default) && isset($connections[$default]) ? $default : (string) array_key_first($connections), $connections];
    }

    private function open(string $name, mixed $value): Connection
    {
        if (!is_string($value) && !is_array($value)) {
            throw new InvalidArgumentException("The connection \"$name\" is neither text nor an object.");
        }
        try {
            $info = ConnectionInfo::parse($value);
        } catch (InvalidArgumentException $e) {
            throw new InvalidArgumentException("Connection \"$name\": {$e->getMessage()}");
        }
        if ($info->dialect === Dialect::Sqlite && $name !== 'panel') {
            throw new InvalidArgumentException("The connection \"$name\" is SQLite, a file on the game server that a website cannot reach. The plugins must use MySQL, MariaDB or PostgreSQL.");
        }
        $connection = new Connection($name, $info);
        try {
            $connection->value('SELECT 1');
        } catch (DbException $e) {
            $this->log->error('installer', $e);
            throw new InvalidArgumentException("The connection \"$name\" does not open. Check the host, name, user and password, and that the database lets this web host in. The database's own answer is in storage/logs.");
        }

        return $connection;
    }

    /** @param array<string, mixed> $config */
    private function write(array $config): void
    {
        $php = "<?php\n\ndefined('SP_ROOT') || exit;\n\nreturn " . var_export($config, true) . ";\n";
        $temporary = $this->configFile . '.' . bin2hex(random_bytes(4)) . '.php';
        if (@file_put_contents($temporary, $php, LOCK_EX) === false || !chmod($temporary, 0600) || !rename($temporary, $this->configFile)) {
            throw new RuntimeException('config/config.php could not be written.');
        }
        if (function_exists('opcache_invalidate')) {
            @opcache_invalidate($this->configFile, true);
        }
    }
}
