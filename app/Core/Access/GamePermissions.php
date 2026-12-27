<?php

declare(strict_types=1);

namespace App\Core\Access;

use App\Core\Module\Hooks;

defined('SP_ROOT') || exit;

/**
 * The in-game permissions a player holds, such as vip (POC §9.3). A website cannot ask a running server, so they come
 * from the game.permissions hook and from the game permissions of the player's roles.
 */
final readonly class GamePermissions
{
    public function __construct(private Hooks $hooks)
    {
    }

    /**
     * A module that fails adds nothing, and the second value is then false: the player may hold more than is listed.
     *
     * @param list<Role> $roles the player's own
     * @return array{list<string>, bool}
     */
    public function of(string $steamId, array $roles): array
    {
        [$answers, $complete] = $this->hooks->ask('game.permissions', [$steamId]);
        $all = array_merge(...array_map(static fn (Role $r): array => $r->game, $roles), ...array_filter($answers, is_array(...)));

        return [array_values(array_unique(array_filter($all, is_string(...)))), $complete];
    }
}
