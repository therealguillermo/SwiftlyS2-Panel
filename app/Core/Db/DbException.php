<?php

declare(strict_types=1);

namespace App\Core\Db;

use PDOException;
use RuntimeException;

defined('SP_ROOT') || exit;

/**
 * A database could not answer. Pages say so: an outage must never read as "no bans".
 * The message names the connection only; the driver's own text can hold the host and user, so it goes to the log.
 */
final class DbException extends RuntimeException
{
    public function __construct(public readonly string $connection, PDOException $previous)
    {
        parent::__construct("The database connection \"$connection\" is unavailable.", 0, $previous);
    }

    public function driverMessage(): string
    {
        return (string) $this->getPrevious()?->getMessage();
    }
}
