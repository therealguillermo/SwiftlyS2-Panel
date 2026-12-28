<?php

declare(strict_types=1);

namespace App\Core\Auth;

use App\Core\Access\{Permissions, Role};

defined('SP_ROOT') || exit;

/** Whoever makes this request. A guest has no id and no SteamID. */
final readonly class User
{
    /** @param list<Role> $roles highest weight first */
    public function __construct(
        public ?int $id,
        public ?string $steamId,
        public string $name,
        public ?string $avatarHash,
        public array $roles,
        public ?string $locale = null,
    ) {
    }

    public function isGuest(): bool
    {
        return $this->steamId === null;
    }

    public function can(string $permission): bool
    {
        return Permissions::any($this->permissions(), $permission);
    }

    /** @return list<string> */
    public function permissions(): array
    {
        return array_values(array_unique(array_merge(...array_map(static fn (Role $r): array => $r->panel, $this->roles))));
    }

    /** Can open at least one admin page: those of a module take one of these. */
    public function isStaff(): bool
    {
        foreach ($this->permissions() as $permission) {
            if (preg_match('/^(\*|(panel|admins)\..+|.+\.(manage|catalog|ledger\.view|\*))$/Di', $permission) === 1) {
                return true;
            }
        }

        return false;
    }

    /** The role that names the user. */
    public function topRole(): ?Role
    {
        return $this->roles[0] ?? null;
    }

    public function weight(): int
    {
        return $this->topRole()->weight ?? 0;
    }
}
