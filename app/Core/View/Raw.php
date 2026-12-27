<?php

declare(strict_types=1);

namespace App\Core\View;

use Stringable;

defined('SP_ROOT') || exit;

/** HTML that is already safe. Everything else is escaped when it is printed. */
final readonly class Raw implements Stringable
{
    public function __construct(private string $html)
    {
    }

    public function __toString(): string
    {
        return $this->html;
    }
}
