<?php

declare(strict_types=1);

namespace App\Core\Schedule;

use Closure;
use InvalidArgumentException;

defined('SP_ROOT') || exit;

/** Work that repeats without a visitor asking for it. Core and modules add theirs through the hook "cron". */
final readonly class Task
{
    /**
     * @param string $id starts with the module's id, as in 'duels.cleanup'; its last run is remembered under it
     * @param int $seconds how long after one run the next is due; it can be later, never earlier
     * @param Closure(): void $run what throws has failed, and is tried again sooner. Keep it short: do a part, and the rest next time
     */
    public function __construct(public string $id, public int $seconds, public Closure $run)
    {
        if (strlen($id) > 64 || !preg_match('/^[a-z][a-z0-9]*(\.[a-z0-9_-]+)+$/D', $id)) {
            throw new InvalidArgumentException("\"$id\" is not a task id; write one like \"duels.cleanup\".");
        }
        if ($seconds < 60) {
            throw new InvalidArgumentException("The task $id can run at most once a minute.");
        }
    }
}
