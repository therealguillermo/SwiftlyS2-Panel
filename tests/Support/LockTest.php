<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Core\Support\Lock;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class LockTest extends TestCase
{
    private string $folder;

    protected function setUp(): void
    {
        $this->folder = sys_get_temp_dir() . '/sp-lock-' . bin2hex(random_bytes(6));
        mkdir($this->folder);
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), glob("$this->folder/*") ?: []);
        rmdir($this->folder);
    }

    public function testProcessesTakeTurns(): void
    {
        $work = 'define("SP_ROOT", $argv[1]); require SP_ROOT . "/app/Core/Support/Lock.php";
            (new App\Core\Support\Lock($argv[2]))->run("count", function () use ($argv) {
                $file = $argv[2] . "/number";
                $number = (int) @file_get_contents($file);
                usleep(50000);
                file_put_contents($file, $number + 1);
            });';
        $running = [];
        for ($i = 0; $i < 4; $i++) {
            $process = proc_open([PHP_BINARY, '-r', $work, '--', SP_ROOT, $this->folder], [], $pipes);
            self::assertIsResource($process);
            $running[] = $process;
        }
        self::assertSame([0, 0, 0, 0], array_map(proc_close(...), $running));
        self::assertSame('4', file_get_contents("$this->folder/number"));
    }

    public function testAFailureLetsTheNextOneIn(): void
    {
        $lock = new Lock($this->folder);
        try {
            $lock->run('a', static fn () => throw new RuntimeException('no'));
            self::fail('It hid the failure');
        } catch (RuntimeException $e) {
            self::assertSame('no', $e->getMessage());
        }
        self::assertSame(5, $lock->run('a', static fn (): int => 5));
    }
}
