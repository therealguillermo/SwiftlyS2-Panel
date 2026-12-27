<?php

declare(strict_types=1);

namespace Modules\Shop;

use RuntimeException;

defined('SP_ROOT') || exit;

/** Why the shop says no, as a text the player reads: shop.no.<reason>. */
final class Refused extends RuntimeException
{
    /** @param array<string, string|int> $values */
    public function __construct(public readonly string $reason, public readonly array $values = [])
    {
        parent::__construct($reason);
    }
}
