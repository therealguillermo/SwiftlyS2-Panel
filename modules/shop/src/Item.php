<?php

declare(strict_types=1);

namespace Modules\Shop;

defined('SP_ROOT') || exit;

/** One item as a module registers it with ShopCore. */
final readonly class Item
{
    public function __construct(
        public string $id,
        public string $name,
        public string $module,
        public string $category,
        public string $subcategory,
        public int $price,
        /** Null: a share of the price. */
        public ?int $sellPrice,
        /** Seconds; 0 is for good. */
        public int $duration,
        public string $type,
        public string $team,
        public bool $isEnabled,
        public bool $canBeSold,
        public bool $isEquipable,
        public string $permission,
        /** #rrggbb or a CSS colour name; rainbow, random, team; '' for none. */
        public string $color,
        /** Whether the operator lets its module sell on the website. */
        public bool $isOnWeb,
    ) {
    }

    /** ShopCore remembers who owns it. */
    public function isKept(): bool
    {
        return $this->isEquipable && $this->type !== 'Consumable';
    }

    /**
     * Whether the website can sell it. Consumables and VIP take effect the moment they are bought, in game, and an item
     * for one team is sold only to a player who is in it.
     */
    public function isForWeb(): bool
    {
        return $this->isOnWeb && $this->isEnabled && $this->isKept() && $this->team === 'Any' && $this->price > 0;
    }
}
