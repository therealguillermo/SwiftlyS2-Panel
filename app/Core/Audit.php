<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\Auth\User;
use App\Core\Db\{Connection, PanelTables};
use App\Core\Module\Change;
use App\Core\Support\Time;

defined('SP_ROOT') || exit;

/** sp_audit_log: every write the panel makes anywhere, with what was there before (POC §15). */
final class Audit
{
    /** @var list<Change> */
    private array $new = [];

    public function __construct(private readonly Connection $db, private readonly PanelTables $tables)
    {
    }

    /** @param array<string, mixed> $details before and after, connection, row ids; never a secret */
    public function record(User $user, string $ip, string $action, string $targetType, string $targetId, array $details = []): void
    {
        $this->db->insert($this->tables->name('audit_log'), [
            'user_id' => $user->id,
            'steam_id' => $user->steamId === null ? null : (int) $user->steamId,
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => mb_substr($targetId, 0, 64),
            'details' => json_encode($details, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'ip' => $ip,
            'created_at' => Time::now(),
        ]);
        $this->new[] = new Change($action, $user->steamId, $targetType, $targetId, $details);
    }

    /** @return list<Change> recorded in this request; each is handed out once */
    public function takeNew(): array
    {
        [$new, $this->new] = [$this->new, []];

        return $new;
    }

    /** @return list<array<string, mixed>> newest first */
    public function latest(int $limit, int $offset = 0): array
    {
        [$log, $users] = [$this->db->quote($this->tables->name('audit_log')), $this->db->quote($this->tables->name('users'))];

        return $this->db->all(
            "SELECT a.*, u.persona_name FROM $log a LEFT JOIN $users u ON u.id = a.user_id ORDER BY a.id DESC LIMIT :limit OFFSET :offset",
            ['limit' => $limit, 'offset' => $offset],
        );
    }

    public function count(): int
    {
        return (int) $this->db->value("SELECT COUNT(*) FROM {$this->db->quote($this->tables->name('audit_log'))}");
    }
}
