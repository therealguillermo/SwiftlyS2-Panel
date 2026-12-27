<?php

declare(strict_types=1);

namespace App\Core\Module;

use App\Core\View\Text;

defined('SP_ROOT') || exit;

final readonly class NavEntry
{
    /**
     * @param string $id what the saved layout orders by, so it must stay the same between releases
     * @param string|Text $label a translation key, or the owner's own words
     */
    public function __construct(
        public string $id,
        public string|Text $label,
        public string $url,
        public string $icon,
        public int $weight = 100,
        public ?string $permission = null,
        public bool $opensNewTab = false,
    ) {
    }

    public function renamed(string $name): self
    {
        return new self($this->id, new Text($name), $this->url, $this->icon, $this->weight, $this->permission, $this->opensNewTab);
    }
}
