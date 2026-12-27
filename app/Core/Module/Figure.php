<?php

declare(strict_types=1);

namespace App\Core\Module;

use Closure;

defined('SP_ROOT') || exit;

/** One number with its label, such as who is playing now. Its value is only asked for when it is shown. */
final readonly class Figure
{
    /**
     * @param string $id what the saved layout orders by, so it must stay the same between releases
     * @param string $label a translation key
     * @param Closure(): (int|array{int, int}|null) $value the number, or the number and what it is out of; null leaves it out
     * @param string $tone success, info, gold, danger, caution, accent or legend
     */
    public function __construct(
        public string $id,
        public string $label,
        public Closure $value,
        public string $icon,
        public string $tone = 'info',
    ) {
    }
}
