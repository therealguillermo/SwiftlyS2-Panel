<?php

declare(strict_types=1);

namespace Modules\Ranks;

use App\Core\Module\ModuleSettings;

defined('SP_ROOT') || exit;

/** One set of Ranks tables: a server family's own leaderboard (POC §8.2). */
final readonly class Ladder
{
    public function __construct(
        public string $id,
        public string $name,
        public string $connection,
        private string $prefix,
        private string $suffix,
        public int $startPoints,
        public Tiers $tiers,
        public bool $isElo = false,
    ) {
    }

    /** The full name of one of the plugin's tables on these servers. */
    public function table(string $name): string
    {
        return ModuleSettings::affixed($name, $this->prefix, $this->suffix);
    }
}
