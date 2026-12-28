<?php

declare(strict_types=1);

namespace App\Core\Site;

use App\Core\Db\{Connection, PanelTables};
use App\Core\Support\Time;

defined('SP_ROOT') || exit;

/** sp_pages and sp_nav_links: what the owner adds without a module. */
final class Pages
{
    public const array MENUS = ['', 'public', 'footer'];
    public const array SIZES = ['', 'wide', 'narrow', 'full'];

    /** @var list<array{id: int, slug: string, title: string, icon: string, menu: string, home: string}>|null */
    private ?array $pages = null;

    public function __construct(private readonly Connection $db, private readonly PanelTables $tables)
    {
    }

    /** @return list<array{id: int, slug: string, title: string, icon: string, menu: string, home: string}> */
    public function all(): array
    {
        return $this->pages ??= array_map(static fn (array $r): array => [
            'id' => (int) $r['id'],
            'slug' => (string) $r['slug'],
            'title' => (string) $r['title'],
            'icon' => (string) $r['icon'],
            'menu' => (string) $r['menu'],
            'home' => (string) $r['home_size'],
        ], $this->db->all("SELECT id, slug, title, icon, menu, home_size FROM {$this->table('pages')} ORDER BY title, id"));
    }

    /** @return array{id: int, slug: string, title: string, body: string, icon: string, menu: string, home: string}|null */
    public function find(int|string $key): ?array
    {
        $page = array_column($this->all(), null, is_int($key) ? 'id' : 'slug')[$key] ?? null;

        return $page === null ? null : $page + ['body' => (string) $this->db->value(
            "SELECT body FROM {$this->table('pages')} WHERE id = :id",
            ['id' => $page['id']],
        )];
    }

    /** @param array{slug: string, title: string, body: string, icon: string, menu: string, home: string} $page */
    public function save(?int $id, array $page): int
    {
        $row = [
            'slug' => $page['slug'],
            'title' => $page['title'],
            'body' => $page['body'],
            'icon' => $page['icon'],
            'menu' => $page['menu'],
            'home_size' => $page['home'],
            'updated_at' => Time::now(),
        ];
        $this->pages = null;

        return $this->store('pages', $id, $row);
    }

    public function delete(int $id): void
    {
        $this->pages = null;
        $this->db->execute("DELETE FROM {$this->table('pages')} WHERE id = :id", ['id' => $id]);
    }

    /** @return list<array{id: int, area: string, label: string, url: string, icon: string, newTab: bool}> */
    public function links(): array
    {
        return array_map(static fn (array $r): array => [
            'id' => (int) $r['id'],
            'area' => (string) $r['area'],
            'label' => (string) $r['label'],
            'url' => (string) $r['url'],
            'icon' => (string) $r['icon'],
            'newTab' => (int) $r['new_tab'] === 1,
        ], $this->db->all("SELECT id, area, label, url, icon, new_tab FROM {$this->table('nav_links')} ORDER BY weight, id"));
    }

    /** @param array{area: string, label: string, url: string, icon: string, newTab: bool} $link */
    public function saveLink(?int $id, array $link): int
    {
        return $this->store(
            'nav_links',
            $id,
            ['area' => $link['area'], 'label' => $link['label'], 'url' => $link['url'], 'icon' => $link['icon'], 'new_tab' => (int) $link['newTab']],
        );
    }

    public function deleteLink(int $id): void
    {
        $this->db->execute("DELETE FROM {$this->table('nav_links')} WHERE id = :id", ['id' => $id]);
    }

    /** @param array<string, string|int> $row */
    private function store(string $table, ?int $id, array $row): int
    {
        if ($id === null) {
            $this->db->insert($this->tables->name($table), $row);

            return $this->db->lastInsertId();
        }
        $sets = implode(', ', array_map(static fn (string $c): string => "$c = :$c", array_keys($row)));
        $this->db->execute("UPDATE {$this->table($table)} SET $sets WHERE id = :id", $row + ['id' => $id]);

        return $id;
    }

    private function table(string $name): string
    {
        return $this->db->quote($this->tables->name($name));
    }
}
