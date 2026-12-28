<?php

declare(strict_types=1);

namespace App\Core\Auth;

use App\Core\Db\{Connection, PanelTables};
use App\Core\Support\{SteamId, Time};

defined('SP_ROOT') || exit;

/** Whoever has signed in or was added by staff, and the roles given to them by hand. */
final readonly class Users
{
    public function __construct(private Connection $db, private PanelTables $tables)
    {
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        return $this->db->one("SELECT * FROM {$this->t('users')} WHERE id = :id", ['id' => $id]);
    }

    public function count(string $search = ''): int
    {
        [$where, $params] = $this->matching($search);

        return (int) $this->db->value("SELECT COUNT(*) FROM {$this->t('users')} WHERE $where", $params);
    }

    /** @return list<array<string, mixed>> the last signed in first */
    public function page(string $search, int $limit, int $offset): array
    {
        [$where, $params] = $this->matching($search);

        return $this->db->all(
            "SELECT id, steam_id, persona_name, disabled, last_login_at FROM {$this->t('users')} WHERE $where ORDER BY COALESCE(last_login_at, created_at) DESC, id DESC LIMIT :limit OFFSET :offset",
            $params + ['limit' => $limit, 'offset' => $offset],
        );
    }

    /** Also before their first sign-in, so that a role can wait for them. @return int their id */
    public function add(string $steamId): int
    {
        $find = fn (): mixed => $this->db->value("SELECT id FROM {$this->t('users')} WHERE steam_id = :id", ['id' => (int) $steamId]);
        if ($find() === null) {
            $this->db->upsert($this->tables->name('users'), ['steam_id' => (int) $steamId, 'created_at' => Time::now()], ['steam_id']);
        }

        return (int) $find();
    }

    public function lock(int $id, bool $isLocked): void
    {
        $this->db->execute("UPDATE {$this->t('users')} SET disabled = :disabled WHERE id = :id", ['disabled' => (int) $isLocked, 'id' => $id]);
    }

    /** @param ?string $locale null follows the site */
    public function prefer(int $id, ?string $locale, bool $isPrivate): void
    {
        $this->db->execute(
            "UPDATE {$this->t('users')} SET locale = :locale, profile_private = :private WHERE id = :id",
            ['locale' => $locale, 'private' => (int) $isPrivate, 'id' => $id],
        );
    }

    /**
     * @param list<int> $ids
     * @return array<int, array<int, ?string>> user => role => when it ends, for those still running
     */
    public function roles(array $ids): array
    {
        $roles = [];
        foreach ($ids === [] ? [] : $this->db->all(
            "SELECT user_id, role_id, expires_at FROM {$this->t('user_roles')} WHERE user_id IN (" . implode(', ', $ids) . ') AND (expires_at IS NULL OR expires_at > :now)',
            ['now' => Time::now()],
        ) as $row) {
            $roles[(int) $row['user_id']][(int) $row['role_id']] = $row['expires_at'] === null ? null : (string) $row['expires_at'];
        }

        return $roles;
    }

    /** Giving one again sets its end anew. */
    public function grant(int $id, int $role, ?int $by, ?string $until): void
    {
        $this->db->upsert(
            $this->tables->name('user_roles'),
            ['user_id' => $id, 'role_id' => $role, 'granted_by' => $by, 'expires_at' => $until, 'created_at' => Time::now()],
            ['user_id', 'role_id'],
        );
    }

    public function revoke(int $id, int $role): void
    {
        $this->db->execute("DELETE FROM {$this->t('user_roles')} WHERE user_id = :user AND role_id = :role", ['user' => $id, 'role' => $role]);
    }

    /** @return array{string, array<string, scalar>} */
    private function matching(string $search): array
    {
        $steamId = SteamId::parse($search);

        return match (true) {
            $search === '' => ['1 = 1', []],
            $steamId !== null => ['steam_id = :id', ['id' => (int) $steamId]],
            default => [
                "LOWER(persona_name) LIKE :name ESCAPE '!'",
                ['name' => '%' . strtr(mb_strtolower($search), ['!' => '!!', '%' => '!%', '_' => '!_']) . '%'],
            ],
        };
    }

    private function t(string $table): string
    {
        return $this->db->quote($this->tables->name($table));
    }
}
