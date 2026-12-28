<?php

declare(strict_types=1);

namespace App\Core\Update;

use RuntimeException;

defined('SP_ROOT') || exit;

/** Why an update was not made. The message is a translation key; every file is as it was. */
final class UpdateException extends RuntimeException
{
    /** @param array<string, string> $values */
    public function __construct(string $key, public readonly array $values = [])
    {
        parent::__construct($key);
    }
}
