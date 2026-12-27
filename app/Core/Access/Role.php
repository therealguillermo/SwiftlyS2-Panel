<?php

declare(strict_types=1);

namespace App\Core\Access;

defined('SP_ROOT') || exit;

final readonly class Role
{
    /**
     * @param list<string> $panel
     * @param list<string> $game
     * @param list<array{source: string, value: string}> $links
     */
    public function __construct(
        public int $id,
        public string $slug,
        public string $name,
        public string $color,
        public int $weight,
        public bool $isSystem,
        public string $description,
        public array $panel,
        public array $game,
        public array $links,
    ) {
    }
}
