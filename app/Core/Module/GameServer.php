<?php

declare(strict_types=1);

namespace App\Core\Module;

defined('SP_ROOT') || exit;

/** A game server as one module tells the others of it, through the hook "game.servers". Null is "not known". */
final readonly class GameServer
{
    /**
     * @param string $id stays the same when the name or the address changes; from Admins, its GUID
     * @param string $address 'ip:port', or empty when not known
     */
    public function __construct(
        public string $id,
        public string $name,
        public string $address = '',
        public ?bool $isUp = null,
        public ?string $map = null,
        public ?int $players = null,
        public ?int $slots = null,
    ) {
    }
}
