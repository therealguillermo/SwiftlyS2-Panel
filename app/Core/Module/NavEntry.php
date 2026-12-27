<?php

declare(strict_types=1);

namespace App\Core\Module;

defined('SP_ROOT') || exit;

final readonly class NavEntry
{
    /**
     * @param string $id what the saved layout orders by, so it must stay the same between releases
     * @param string $label a translation key
     */
    public function __construct(
        public string $id,
        public string $label,
        public string $url,
        public string $icon,
        public int $weight = 100,
        public ?string $permission = null,
    ) {
    }
}
