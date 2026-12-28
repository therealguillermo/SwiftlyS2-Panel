<?php

declare(strict_types=1);

namespace App\Core\I18n;

use InvalidArgumentException;

defined('SP_ROOT') || exit;

/**
 * What was sent cannot be used, and why, for whoever sent it. Show it with Phrase::of($e).
 *
 * @phpstan-import-type Value from Phrase
 */
class Refusal extends InvalidArgumentException
{
    public readonly Phrase $why;

    /** @param array<string, Value> $values */
    final public function __construct(string|Phrase $why, array $values = [])
    {
        $this->why = $why instanceof Phrase ? $why : new Phrase($why, $values);
        parent::__construct($this->why->key);
    }
}
