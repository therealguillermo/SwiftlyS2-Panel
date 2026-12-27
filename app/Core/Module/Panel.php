<?php

declare(strict_types=1);

namespace App\Core\Module;

use App\Core\View\{Raw, Text};
use Closure;

defined('SP_ROOT') || exit;

/** One arrangeable block of a page (POC §10.2). It is rendered only when it is shown. */
final readonly class Panel
{
    public const string WIDE = 'wide';
    public const string NARROW = 'narrow';
    public const string FULL = 'full';

    /**
     * @param string $id what the saved layout orders by, so it must stay the same between releases
     * @param string|Text $label a translation key, or the owner's own words
     * @param Closure(): Raw $render
     */
    public function __construct(
        public string $id,
        public string|Text $label,
        public Closure $render,
        public string $size = self::FULL,
        public ?string $permission = null,
    ) {
    }
}
