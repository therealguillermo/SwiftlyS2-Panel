<?php

declare(strict_types=1);

namespace App\Core\Db;

defined('SP_ROOT') || exit;

enum ProbeResult
{
    case Ready;
    /** The table or one of the columns is not there, or this user may not read it. */
    case Unusable;
    /** The database did not answer, so nothing is known about the table. */
    case Unknown;
}
