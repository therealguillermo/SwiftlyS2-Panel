<?php

declare(strict_types=1);

namespace App\Core\Auth;

use App\Core\Db\{Connection, PanelTables};
use App\Core\Support\Time;

defined('SP_ROOT') || exit;

/**
 * Devices that stay signed in after the browser closes. Each has a random token in a cookie; sp_sessions keeps only its
 * SHA-256, so whoever reads the table can sign in as nobody.
 */
class RememberMe
{
    private const string COOKIE = 'sp_remember';
    private const int KEEP_SECONDS = 86_400 * 30;

    public function __construct(
        private readonly Connection $db,
        private readonly PanelTables $tables,
        private readonly string $path,
        private readonly bool $secure,
    )
    {
    }

    /** @return string the device's id */
    public function issue(int $userId, string $ip, string $agent): string
    {
        $token = bin2hex(random_bytes(32));
        $id = hash('sha256', $token);
        $this->db->insert($this->tables->name('sessions'), [
            'id' => $id,
            'user_id' => $userId,
            'ip' => $ip,
            'user_agent' => mb_substr(mb_scrub($agent), 0, 255),
            'created_at' => Time::now(),
            'last_seen_at' => Time::now(),
            'expires_at' => Time::now(self::KEEP_SECONDS),
        ]);
        $this->send($token, time() + self::KEEP_SECONDS);

        return $id;
    }

    /**
     * Whom this browser's cookie stands for. Using it starts its time again.
     *
     * @return array{id: string, steamId: string}|null
     */
    public function restore(): ?array
    {
        $token = $this->token();
        if ($token === null) {
            return null;
        }
        $id = hash('sha256', $token);
        $steamId = $this->db->value(
            "SELECT u.steam_id FROM {$this->t('sessions')} s JOIN {$this->t('users')} u ON u.id = s.user_id WHERE s.id = :id AND s.expires_at > :now AND u.disabled = 0",
            ['id' => $id, 'now' => Time::now()],
        );
        if ($steamId === null) {
            return null;
        }
        $this->db->execute(
            "UPDATE {$this->t('sessions')} SET last_seen_at = :now, expires_at = :until WHERE id = :id",
            ['now' => Time::now(), 'until' => Time::now(self::KEEP_SECONDS), 'id' => $id],
        );
        $this->send($token, time() + self::KEEP_SECONDS);

        return ['id' => $id, 'steamId' => (string) $steamId];
    }

    /** A session that a device started ends with it. */
    public function isKnown(string $id): bool
    {
        return $this->db->value("SELECT 1 FROM {$this->t('sessions')} WHERE id = :id", ['id' => $id]) !== null;
    }

    /** On signing out. */
    public function forgetThis(): void
    {
        $token = $this->token();
        if ($token !== null) {
            $this->db->execute("DELETE FROM {$this->t('sessions')} WHERE id = :id", ['id' => hash('sha256', $token)]);
            $this->send('', 1);
        }
    }

    public function currentId(): ?string
    {
        $token = $this->token();

        return $token === null ? null : hash('sha256', $token);
    }

    /** @return list<array<string, mixed>> the last used first */
    public function devices(int $userId): array
    {
        return $this->db->all(
            "SELECT id, ip, user_agent, created_at, last_seen_at FROM {$this->t('sessions')} WHERE user_id = :user AND expires_at > :now ORDER BY last_seen_at DESC",
            ['user' => $userId, 'now' => Time::now()],
        );
    }

    /** @return int how many */
    public function forget(int $userId, ?string $id = null): int
    {
        return $id === null
            ? $this->db->execute("DELETE FROM {$this->t('sessions')} WHERE user_id = :user", ['user' => $userId])
            : $this->db->execute("DELETE FROM {$this->t('sessions')} WHERE user_id = :user AND id = :id", ['user' => $userId, 'id' => $id]);
    }

    public function sweep(): void
    {
        $this->db->execute("DELETE FROM {$this->t('sessions')} WHERE expires_at <= :now", ['now' => Time::now()]);
    }

    protected function token(): ?string
    {
        $token = $_COOKIE[self::COOKIE] ?? null;

        return is_string($token) && preg_match('/^[0-9a-f]{64}$/D', $token) ? $token : null;
    }

    protected function send(string $token, int $expires): void
    {
        setcookie(
            self::COOKIE,
            $token,
            ['expires' => $expires, 'path' => $this->path, 'secure' => $this->secure, 'httponly' => true, 'samesite' => 'Lax'],
        );
    }

    private function t(string $table): string
    {
        return $this->db->quote($this->tables->name($table));
    }
}
