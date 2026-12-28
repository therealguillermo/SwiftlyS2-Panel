<?php

declare(strict_types=1);

namespace App\Core\Auth;

use App\Core\Access\Roles;
use App\Core\Db\{Connection, PanelTables};
use App\Core\Support\Time;

defined('SP_ROOT') || exit;

/** Ties the session to a panel user and their roles. */
final class Authenticator
{
    /** Someone put in an Admins group is a web moderator within ten minutes (POC §9.2). */
    private const int ROLES_FOR_SECONDS = 600;

    private ?User $current = null;

    public function __construct(
        private readonly Session $session,
        private readonly Connection $db,
        private readonly PanelTables $tables,
        private readonly Roles $roles,
        private readonly ?RememberMe $remember = null,
    ) {
    }

    public function user(): User
    {
        return $this->current ??= $this->load();
    }

    /**
     * @param ?string $device the browser's name, when it is to stay signed in
     * @return bool false when the account is locked out of the panel
     */
    public function signIn(string $steamId, string $ip, ?string $device = null): bool
    {
        $table = $this->db->quote($this->tables->name('users'));
        $row = $this->db->one("SELECT id, disabled FROM $table WHERE steam_id = :id", ['id' => (int) $steamId]);
        if ($row !== null && (bool) $row['disabled']) {
            return false;
        }
        $seen = ['last_login_at' => Time::now(), 'last_login_ip' => $ip];
        if ($row === null) {
            // An upsert, for the same person signing in twice at once.
            $this->db->upsert($this->tables->name('users'), ['steam_id' => (int) $steamId, 'created_at' => Time::now()] + $seen, ['steam_id']);
        } else {
            $this->db->execute(
                "UPDATE $table SET last_login_at = :last_login_at, last_login_ip = :last_login_ip WHERE steam_id = :id",
                $seen + ['id' => (int) $steamId],
            );
        }
        $this->session->renew();
        $this->session->set('steam_id', $steamId);
        if ($device !== null && $this->remember !== null) {
            $id = (int) $this->db->value("SELECT id FROM $table WHERE steam_id = :id", ['id' => (int) $steamId]);
            $this->session->set('device', $this->remember->issue($id, $ip, $device));
        }
        $this->current = null;

        return true;
    }

    public function signOut(): void
    {
        $this->remember?->forgetThis();
        $this->session->destroy();
        $this->current = null;
    }

    private function load(): User
    {
        $steamId = $this->steamId();
        $row = !is_string($steamId) ? null : $this->db->one(
            "SELECT id, persona_name, avatar_hash, locale, disabled FROM {$this->db->quote($this->tables->name('users'))} WHERE steam_id = :id",
            ['id' => (int) $steamId],
        );
        if (!is_string($steamId) || $row === null || (bool) $row['disabled']) {
            return $this->build(null, null, '', null, $this->roles->resolve(null, null)[0]);
        }

        return $this->build(
            (int) $row['id'],
            $steamId,
            (string) $row['persona_name'],
            $row['avatar_hash'] === null ? null : (string) $row['avatar_hash'],
            $this->roleIds($steamId, (int) $row['id']),
            $row['locale'] === null ? null : (string) $row['locale'],
        );
    }

    /** The session's, or that of a device which stays signed in. */
    private function steamId(): mixed
    {
        $steamId = $this->session->get('steam_id');
        if ($this->remember === null) {
            return $steamId;
        }
        $device = $this->session->get('device');
        if (is_string($steamId) && is_string($device) && !$this->remember->isKnown($device)) {
            $this->session->renew(); // it was signed out from another device
            $steamId = null;
        }
        if (is_string($steamId)) {
            return $steamId;
        }
        $restored = $this->remember->restore();
        if ($restored === null) {
            return null;
        }
        $this->session->renew();
        $this->session->set('steam_id', $restored['steamId']);
        $this->session->set('device', $restored['id']);

        return $restored['steamId'];
    }

    /** @return list<int> */
    private function roleIds(string $steamId, int $userId): array
    {
        $kept = $this->session->get('roles');
        if (is_array($kept) && ($kept['until'] ?? 0) > time() && is_array($kept['ids'] ?? null)) {
            return array_values(array_map(intval(...), $kept['ids']));
        }
        [$ids, $complete] = $this->roles->resolve($steamId, $userId);
        if ($complete) { // otherwise a plugin database was down: ask again on the next request
            $this->session->set('roles', ['ids' => $ids, 'until' => time() + self::ROLES_FOR_SECONDS]);
        }

        return $ids;
    }

    /** @param list<int> $roleIds */
    private function build(?int $id, ?string $steamId, string $name, ?string $avatar, array $roleIds, ?string $locale = null): User
    {
        // Permissions are read from the roles each time, so editing a role applies at once.
        $roles = array_values(array_intersect_key($this->roles->all(), array_flip($roleIds)));

        return new User($id, $steamId, $name !== '' ? $name : (string) $steamId, $avatar, $roles, $locale);
    }
}
