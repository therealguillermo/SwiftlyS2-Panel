<?php

declare(strict_types=1);

namespace Tests\Schedule;

use App\Core\Db\Connection;
use App\Core\Module\Hooks;
use App\Core\Schedule\{Scheduler, Task};
use App\Core\Support\{Log, Time};
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\Db\DatabaseTestCase;

final class SchedulerTest extends DatabaseTestCase
{
    private string $folder;

    /** @var list<string> */
    private array $ran = [];

    private bool $isBroken = true;

    protected function setUp(): void
    {
        $this->folder = sys_get_temp_dir() . '/sp-cron-' . bin2hex(random_bytes(4));
        mkdir($this->folder);
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), glob("$this->folder/*") ?: []);
        rmdir($this->folder);
        parent::tearDown();
    }

    private function scheduler(Connection $db): Scheduler
    {
        $hooks = new Hooks(static fn () => null);
        $hooks->on('cron', fn (): Task => new Task('duels.broken', 3600, function (): void {
            $this->ran[] = 'broken';
            $this->isBroken && throw new RuntimeException('no');
        }), 10);
        $hooks->on('cron', static fn (): Task => new Task('Bad id', 3600, static fn () => null)); // left out, the rest runs
        $hooks->on('cron', fn (): Task => new Task('duels.cleanup', 3600, function (): void {
            $this->ran[] = 'cleanup';
        }));

        return new Scheduler($db, $this->tables(), $hooks, new Log(sys_get_temp_dir()), $this->folder);
    }

    private function age(Connection $db, string $task, int $seconds): void
    {
        $db->execute(
            "UPDATE {$db->quote('sptest_cron_runs')} SET last_run_at = :at WHERE task = :task",
            ['at' => Time::now(-$seconds), 'task' => $task],
        );
    }

    #[DataProvider('databases')]
    public function testRunsWhatIsDueAndAFailureStopsNothing(string $uri): void
    {
        $db = $this->migrated($uri);
        $scheduler = $this->scheduler($db);
        self::assertSame(['duels.broken' => 'failed', 'duels.cleanup' => 'ok'], $scheduler->run(60));
        self::assertSame([], $scheduler->run(60), 'nothing is due again yet');

        // A failure is tried again after ten minutes, a success after its own time.
        $this->age($db, 'duels.broken', 700);
        $this->age($db, 'duels.cleanup', 700);
        $this->isBroken = false;
        self::assertSame(['duels.broken' => 'ok'], $scheduler->run(60));
        $this->age($db, 'duels.cleanup', 3700);
        self::assertSame(['duels.cleanup' => 'ok'], $scheduler->run(60));
        self::assertSame('ok', $scheduler->overview()['duels.broken']['status']);
    }

    #[DataProvider('databases')]
    public function testWithNoTimeLeftTheRestWaitsAndGoesFirstNextTime(string $uri): void
    {
        $scheduler = $this->scheduler($this->migrated($uri));
        self::assertSame(['duels.broken'], array_keys($scheduler->run(0)));
        self::assertSame(['duels.cleanup'], array_keys($scheduler->run(0)));
    }

    public function testOneProcessAtATimeAndVisitorsLeaveItToCron(): void
    {
        $scheduler = $this->scheduler($this->migrated('sqlite://:memory:'));
        self::assertTrue($scheduler->wantsVisitor());
        $other = fopen("$this->folder/cron.lock", 'c');
        self::assertNotFalse($other);
        flock($other, LOCK_EX);
        self::assertSame([], $scheduler->run(60));
        fclose($other);
        self::assertNotSame([], $scheduler->run(60));
        self::assertFalse($scheduler->wantsVisitor(), 'it has just looked');
        touch("$this->folder/cron.lock", time() - 120);
        self::assertTrue($scheduler->wantsVisitor());
        $scheduler->markExternal();
        self::assertFalse($scheduler->wantsVisitor());
        touch("$this->folder/cron.external", time() - 7200);
        self::assertTrue($scheduler->wantsVisitor(), 'cron has stopped');
    }

    public function testATaskCannotRunEverySecond(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Task('duels.busy', 1, static fn () => null);
    }
}
