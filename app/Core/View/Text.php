<?php

declare(strict_types=1);

namespace App\Core\View;

defined('SP_ROOT') || exit;

/** What the owner wrote themselves, where a translation key would stand. $t() prints either. */
final readonly class Text
{
    public function __construct(public string $value)
    {
    }
}
