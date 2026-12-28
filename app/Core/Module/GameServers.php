<?php

declare(strict_types=1);

namespace App\Core\Module;

defined('SP_ROOT') || exit;

/** The community's game servers, whichever modules know them. Empty when none does. */
final readonly class GameServers
{
    public function __construct(private Hooks $hooks)
    {
    }

    /** @return list<GameServer> in the order of whoever answers; the first to name an id wins */
    public function all(): array
    {
        $servers = [];
        foreach ($this->hooks->collect('game.servers') as $answer) {
            foreach (is_array($answer) ? $answer : [] as $server) {
                if ($server instanceof GameServer) {
                    $servers["#$server->id"] ??= $server;
                }
            }
        }

        return array_values($servers);
    }

    public function find(string $id): ?GameServer
    {
        foreach ($this->all() as $server) {
            if ($server->id === $id) {
                return $server;
            }
        }

        return null;
    }
}
