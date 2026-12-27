<?php

declare(strict_types=1);

namespace App\Core\Db;

use InvalidArgumentException;

defined('SP_ROOT') || exit;

/** Names of the panel's own tables. The prefix keeps them apart from the plugins' in a shared database. */
final readonly class PanelTables
{
    public function __construct(public string $prefix = 'sp_')
    {
        if (!preg_match('/^[a-z][a-z0-9_]{0,15}_$/D', $prefix)) {
            throw new InvalidArgumentException('The table prefix must be lowercase letters, digits and underscores, and end in an underscore.');
        }
    }

    public function name(string $table): string
    {
        return $this->prefix . $table;
    }
}
