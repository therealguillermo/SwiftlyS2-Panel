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

    /** Two transactions waited for each other, and the database ended this one. Nothing of it was written. */
    public function isDeadlock(): bool
    {
        return in_array($this->errorInfo()[0] ?? '', ['40001', '40P01'], true);
    }

    /** A row with this key is there already. */
    public function isDuplicate(): bool
    {
        [$state, $code] = $this->errorInfo() + ['', 0];

        return $state === '23505' || ($state === '23000' && ($code === 1062 || str_contains($this->driverMessage(), 'UNIQUE constraint')));
    }

    /** @return array<int, mixed> SQLSTATE and the driver's own code */
    private function errorInfo(): array
    {
        $previous = $this->getPrevious();

        return $previous instanceof PDOException ? $previous->errorInfo ?? [] : [];
    }

    public function driverMessage(): string
    {
        return (string) $this->getPrevious()?->getMessage();
    }
}
