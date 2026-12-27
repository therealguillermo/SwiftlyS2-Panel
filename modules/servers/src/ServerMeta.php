<?php

declare(strict_types=1);

namespace Modules\Servers;

use App\Core\Db\{Connection, PanelTables};
use App\Core\Settings;

defined('SP_ROOT') || exit;

/** The owner's own names, modes, order and map pictures. */
final class ServerMeta
{
    public const array NONE = ['name' => '', 'mode' => '', 'order' => 0, 'hidden' => false, 'query' => ''];

    /** @var array<string, array{name: string, mode: string, order: int, hidden: bool, query: string}>|null */
    private ?array $all = null;

    public function __construct(private readonly Connection $db, private readonly PanelTables $tables, private readonly Settings $settings)
    {
    }

    /** @return array{name: string, mode: string, order: int, hidden: bool, query: string} */
    public function of(string $guid): array
    {
        if ($this->all === null) {
            $this->all = [];
            foreach ($this->db->all("SELECT * FROM {$this->db->quote($this->tables->name('server_meta'))}") as $r) {
                $this->all[(string) $r['server_guid']] = [
                    'name' => (string) $r['display_name'],
                    'mode' => (string) $r['mode'],
                    'order' => (int) $r['sort_order'],
                    'hidden' => (int) $r['hidden'] === 1,
                    'query' => (string) $r['query_host'],
                ];
            }
        }

        return $this->all[$guid] ?? self::NONE;
    }

    /** @param array{name: string, mode: string, order: int, hidden: bool, query: string} $meta */
    public function save(string $guid, array $meta): void
    {
        $this->db->upsert($this->tables->name('server_meta'), [
            'server_guid' => $guid,
            'display_name' => $meta['name'],
            'mode' => $meta['mode'],
            'sort_order' => $meta['order'],
            'hidden' => (int) $meta['hidden'],
            'query_host' => $meta['query'],
        ], ['server_guid']);
        $this->all = null;
    }

    /** @return array<string, string> map => path of its picture */
    public function pictures(): array
    {
        $saved = $this->settings->get('servers', 'maps');
        $pictures = [];
        foreach (is_array($saved) ? $saved : [] as $map => $path) {
            if (is_string($path)) {
                $pictures[(string) $map] = $path;
            }
        }

        return $pictures;
    }

    /** @param array<string, string> $pictures */
    public function savePictures(array $pictures): void
    {
        ksort($pictures);
        $this->settings->set('servers', 'maps', $pictures);
    }
}
