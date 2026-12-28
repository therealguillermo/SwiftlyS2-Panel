<?php

declare(strict_types=1);

namespace App\Core\I18n;

use Throwable;

defined('SP_ROOT') || exit;

/**
 * A text that is translated when it is shown: the reader's language is not known yet where most messages are made.
 *
 * @phpstan-type Value string|int|Phrase|list<string|Phrase>
 */
final readonly class Phrase
{
    /**
     * @param string $key a translation key, or plain text, which is shown as it is
     * @param array<string, Value> $values for the {placeholders}; a list is joined with commas
     */
    public function __construct(public string $key, public array $values = [])
    {
    }

    /** What an exception has to say to the visitor. Only for those whose message is meant for them. */
    public static function of(Throwable $e): self
    {
        return $e instanceof Refusal ? $e->why : new self($e->getMessage());
    }
}
