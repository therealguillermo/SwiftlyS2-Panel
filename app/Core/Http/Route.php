<?php

declare(strict_types=1);

namespace App\Core\Http;

use Closure;

defined('SP_ROOT') || exit;

final readonly class Route
{
    /**
     * @param Closure(Request, array<string, string>): Response $handler
     * @param ?string $permission checked before the handler runs; the action checks again before it writes
     */
    public function __construct(
        public string $name,
        public string $method,
        public string $pattern,
        public Closure $handler,
        public ?string $permission = null,
    ) {
    }
}
