<?php

declare(strict_types=1);

namespace Modules\Admins;

use App\Core\Access\{GamePermissions, Permissions, RolePolicy, Roles};
use App\Core\Auth\User;
use App\Core\I18n\Phrase;

defined('SP_ROOT') || exit;

/**
 * Keeps admins.admins.manage from being a way to become more than one is, as RolePolicy does for roles: nobody changes
 * whoever outranks them, or hands out what they do not hold. Web roles can follow the groups and permissions given
 * here, so those of a higher role are out of reach too. Only * is above all of it.
 *
 * @phpstan-import-type Entry from AdminEditor
 */
final readonly class AccessPolicy
{
    public function __construct(private AdminAccess $access, private Roles $roles, private GamePermissions $game)
    {
    }

    /** @param ?string $target the admin's SteamID, or null for a group, which goes by its own immunity */
    public function canEdit(User $user, ?string $target, int $immunity = 0): bool
    {
        $own = (string) $user->steamId;

        return $user->can('*') || ($target === null ? $this->access->outranks($this->access->immunity($own), $immunity) : $this->access->canTarget($own, $target, null));
    }

    /**
     * What an entry already gives may stay when something else about it changes, unless it is to reach further servers.
     *
     * @param Entry|null $before
     * @param Entry $after
     * @return ?Phrase why it is refused
     */
    public function refusal(User $user, ?array $before, array $after): ?Phrase
    {
        if ($user->can('*')) {
            return null;
        }
        $own = $this->access->immunity((string) $user->steamId);
        $folded = static fn (array $list): array => array_map(AdminAccess::fold(...), $list);
        $reachesFurther = array_diff($folded($after['servers']), $folded($before['servers'] ?? [])) !== [];
        $kept = $before === null || $reachesFurther ? ['permissions' => [], 'groups' => [], 'immunity' => 0] : $before;
        if ($after['immunity'] > max($own, $kept['immunity'])) {
            return new Phrase('admins.no.moreimmunity', ['own' => $own]);
        }
        $held = $this->game->of((string) $user->steamId, $user->roles)[0];
        $groups = array_diff($folded($after['groups']), $folded($kept['groups']));
        $given = [array_diff($after['permissions'], $kept['permissions'])];
        foreach ($groups as $name) {
            $group = $this->access->groups()[$name] ?? null;
            if (($group['immunity'] ?? 0) > $own) {
                return new Phrase('admins.no.group', ['name' => $name]);
            }
            $given[] = $group['permissions'] ?? [];
        }
        $given = array_merge(...$given);
        foreach ($given as $permission) {
            if (!Permissions::any($held, $permission)) {
                return new Phrase('roles.no.give', ['permission' => $permission]);
            }
        }

        return RolePolicy::rulesRefusal($user, $this->roles->all(), ['admins.group' => $groups, 'admins.permission' => $given]);
    }
}
