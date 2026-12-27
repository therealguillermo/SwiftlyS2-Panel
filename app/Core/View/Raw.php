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

    /** The text it stands for, for putting into other text that is escaped afterwards. */
    public function plain(): string
    {
        return html_entity_decode($this->html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
}
