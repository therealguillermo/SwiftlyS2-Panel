<?php

declare(strict_types=1);

namespace App\Core\Support;

use Closure;
use RuntimeException;

defined('SP_ROOT') || exit;

/**
 * One request at a time, for "is it there already? then add it" on a table without a unique key. It holds off the
 * panel only, not the game servers.
 */
final readonly class Lock
{
    public function __construct(private string $folder)
    {
    }

    /**
     * Waits for its turn. Read inside $work what it decides on: what was read before may have changed since.
     *
     * @template T
     * @param Closure(): T $work
     * @return T
     */
    public function run(string $name, Closure $work): mixed
    {
        $file = @fopen("$this->folder/$name.lock", 'c');
        if ($file === false || !flock($file, LOCK_EX)) {
            throw new RuntimeException("Cannot lock $name.lock in storage/locks.");
        }
        try {
            return $work();
        } finally {
            fclose($file);
        }
    }
}
