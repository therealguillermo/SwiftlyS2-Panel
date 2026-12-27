<?php

declare(strict_types=1);

namespace Modules\Shop;

defined('SP_ROOT') || exit;

/** An item a player has. Until it is equipped for the first time, a timed one bought here has no end. */
final readonly class Owned
{
    public function __construct(public string $id, public bool $isEquipped, public int $expires)
    {
    }
}
