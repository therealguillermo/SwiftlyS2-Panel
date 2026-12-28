<?php

declare(strict_types=1);

namespace App\Core\Schedule;

use App\Core\Db\{Connection, PanelTables};
use App\Core\Module\Hooks;
use App\Core\Support\{Log, Time};
use Throwable;

defined('SP_ROOT') || exit;

/**
 * Runs what is due (POC §14): after a page has been sent, or from cron.php where the host has cron. One process at a
 * time, and a task that fails or is cut off does not keep the others from running.
 */
final readonly class Scheduler
{
    /** Visitors trigger a look at most this often. */
    private const int LOOK_SECONDS = 60;

    /** After a failure, unless the task repeats sooner than that anyway. */
    private const int RETRY_SECONDS = 600;

    /** While cron.php has run within this time, visitors trigger nothing. */
    private const int EXTERNAL_SECONDS = 3600;

    public function __construct(private Connection $db, private PanelTables $tables, private Hooks $hooks, private Log $log, private string $folder)
    {
    }

    /** Whether a visitor's request should run it. Costs no query, because every page asks. */
    public function wantsVisitor(): bool
    {
        clearstatcache();

        return !$this->isExternal() && (int) @filemtime("$this->folder/cron.lock") <= time() - self::LOOK_SECONDS;
    }

    public function isExternal(): bool
    {
        return (int) @filemtime("$this->folder/cron.external") > time() - self::EXTERNAL_SECONDS;
    }

    public function markExternal(): void
    {
        @touch("$this->folder/cron.external");
    }

    /**
     * @param int $budget seconds after which no further task is started
     * @return array<string, string> task => 'ok' or 'failed', for those that ran
     */
    public function run(int $budget): array
    {
        $lock = @fopen("$this->folder/cron.lock", 'c');
        if ($lock === false || !flock($lock, LOCK_EX | LOCK_NB)) {
            return [];
        }
        @touch("$this->folder/cron.lock");
        $end = time() + $budget;
        $ran = [];
        try {
            foreach ($this->due() as $task) {
                if ($ran !== [] && time() >= $end) {
                    break;
                }
                // Noted first, so that one the host kills half way is not started again at once.
                $this->note($task->id, 'running', null);
                try {
                    ($task->run)();
                    $this->note($task->id, $ran[$task->id] = 'ok', null);
                } catch (Throwable $e) {
                    $this->log->error("task $task->id", $e);
                    $this->note($task->id, $ran[$task->id] = 'failed', mb_substr($e->getMessage(), 0, 500));
                }
            }
        } finally {
            fclose($lock);
        }

        return $ran;
    }

    /** @return array<string, array{seconds: int, at: ?string, status: ?string}> every task there is now, with its last run in UTC */
    public function overview(): array
    {
        $rows = $this->rows();

        return array_map(static fn (Task $t): array => [
            'seconds' => $t->seconds,
            'at' => isset($rows[$t->id]) ? (string) $rows[$t->id]['last_run_at'] : null,
            'status' => isset($rows[$t->id]) ? (string) $rows[$t->id]['last_status'] : null,
        ], $this->tasks());
    }

    /** @return array<string, Task> */
    private function tasks(): array
    {
        $tasks = [];
        foreach ($this->hooks->collect('cron') as $task) {
            if ($task instanceof Task) {
                $tasks[$task->id] ??= $task;
            }
        }

        return $tasks;
    }

    /** @return list<Task> the one that has waited longest first */
    private function due(): array
    {
        $rows = $this->rows();
        $since = [];
        $due = [];
        foreach ($this->tasks() as $id => $task) {
            $row = $rows[$id] ?? null;
            $since[$id] = $row === null ? 0 : Time::fromUtc((string) $row['last_run_at'])->getTimestamp();
            $wait = $row === null || $row['last_status'] === 'ok' ? $task->seconds : min($task->seconds, self::RETRY_SECONDS);
            if ($since[$id] + $wait <= time()) {
                $due[] = $task;
            }
        }
        usort($due, static fn (Task $a, Task $b): int => $since[$a->id] <=> $since[$b->id]);

        return $due;
    }

    /** @return array<string, array<string, mixed>> */
    private function rows(): array
    {
        return array_column($this->db->all("SELECT * FROM {$this->db->quote($this->tables->name('cron_runs'))}"), null, 'task');
    }

    private function note(string $task, string $status, ?string $error): void
    {
        $this->db->upsert(
            $this->tables->name('cron_runs'),
            ['task' => $task, 'last_run_at' => Time::now(), 'last_status' => $status, 'last_error' => $error],
            ['task'],
        );
    }
}
