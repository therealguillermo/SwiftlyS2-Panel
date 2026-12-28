<?php

declare(strict_types=1);

namespace App\Core\Access;

use App\Core\Auth\User;

defined('SP_ROOT') || exit;

/**
 * Keeps panel.roles from being a way to become owner: nobody edits a role as high as their own, or hands out a
 * permission they do not hold. Only * is above both.
 */
final class RolePolicy
{
    public static function canEdit(User $user, ?Role $role): bool
    {
        return $user->can('*') || ($user->can('panel.roles') && ($role === null || $role->weight < $user->weight()));
    }

    /**
     * What a lower role already holds may stay when something else about it changes. Who is in it may not, though:
     * a rule for themselves would give the editor everything the role holds.
     *
     * @param list<string> $panel panel permissions the role would have
     * @param list<string> $game game permissions the role would have
     * @param list<array{source: string, value: string}> $links its rules for automatic membership
     * @return ?string why it is refused
     */
    public static function refusal(User $user, ?Role $role, int $weight, array $panel, array $game, array $links): ?string
    {
        if ($user->can('*')) {
            return null;
        }
        if (!self::canEdit($user, $role) || $weight >= $user->weight()) {
            return 'You can only change roles below your own.';
        }
        $sameMembers = $role !== null && self::sorted($role->links) === self::sorted($links);
        $given = [
            [$sameMembers ? array_diff($panel, $role->panel) : $panel, $user->permissions()],
            [$sameMembers ? array_diff($game, $role->game) : $game, array_merge(...array_column($user->roles, 'game'))],
        ];
        foreach ($given as [$permissions, $held]) {
            foreach ($permissions as $permission) {
                // 'panel.*' is held only by someone with panel.* or *, not by the holder of one key below it.
                if (!Permissions::any($held, $permission)) {
                    return "You cannot give a permission you do not have: $permission.";
                }
            }
        }

        return null;
    }

    /**
     * Giving a role to one user by hand. It gives all the role holds, so all of that must be the giver's own.
     *
     * @return ?string a translation key for why it is refused
     */
    public static function grantRefusal(User $user, Role $role): ?string
    {
        if ($role->isSystem) {
            return $role->slug === Roles::OWNER ? 'users.no.owner' : 'users.no.builtin'; // the others follow by themselves
        }
        if ($user->can('*')) {
            return null;
        }
        if ($role->weight >= $user->weight()) {
            return 'users.no.weight';
        }
        $game = array_merge(...array_column($user->roles, 'game'));
        foreach ([[$role->panel, $user->permissions()], [$role->game, $game]] as [$permissions, $held]) {
            foreach ($permissions as $permission) {
                if (!Permissions::any($held, $permission)) {
                    return 'users.no.permission';
                }
            }
        }

        return null;
    }

    /**
     * Locking someone out, or taking a role from them.
     *
     * @param list<Role> $roles all that the other one holds
     * @param bool $isComplete whether those are certain
     * @return ?string a translation key for why it is refused
     */
    public static function userRefusal(User $user, string $steamId, array $roles, bool $isComplete): ?string
    {
        return match (true) {
            $user->steamId === $steamId => 'users.no.self',
            $user->can('*') => null,
            !$isComplete => 'users.no.unknown',
            max([0, ...array_column($roles, 'weight')]) >= $user->weight() => 'users.no.above',
            default => null,
        };
    }

    /**
     * Roles follow what the plugins hold, so writing there can give one: a group in Admins, a VIP group. That of a role
     * which is not below the user's own is refused, unless it is theirs already.
     *
     * @param array<Role> $roles all of them
     * @param array<string, array<string>> $given role source => the values that would be given
     * @return ?string why it is refused
     */
    public static function rulesRefusal(User $user, array $roles, array $given): ?string
    {
        if ($user->can('*')) {
            return null;
        }
        $mine = array_column($user->roles, 'id');
        foreach ($roles as $role) {
            foreach ($role->links as $link) {
                $values = array_map(mb_strtolower(...), $given[$link['source']] ?? []);
                if ($role->weight >= $user->weight() && !in_array($role->id, $mine, true) && in_array(mb_strtolower($link['value']), $values, true)) {
                    return "That would give the website role $role->name, which is not below your own.";
                }
            }
        }

        return null;
    }

    /**
     * @param list<array{source: string, value: string}> $links
     * @return list<string>
     */
    private static function sorted(array $links): array
    {
        $keys = array_map(static fn (array $l): string => $l['source'] . "\0" . $l['value'], $links);
        sort($keys);

        return $keys;
    }
}
