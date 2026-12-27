<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Core\Support\Cache;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class CacheTest extends TestCase
{
    private string $folder;

    protected function setUp(): void
    {
        $this->folder = sys_get_temp_dir() . '/sp-cache-' . bin2hex(random_bytes(6));
        mkdir($this->folder);
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), glob("$this->folder/*") ?: []);
        rmdir($this->folder);
    }

    public function testAValueIsMadeOnceUntilItExpires(): void
    {
        $cache = new Cache($this->folder);
        $made = 0;
        $make = static function () use (&$made): array {
            return ['n' => ++$made, 'id' => '76561198000000001'];
        };
        self::assertSame(['n' => 1, 'id' => '76561198000000001'], $cache->remember('k', 60, $make));
        self::assertSame(1, $cache->remember('k', 60, $make)['n']);
        self::assertSame(2, $cache->remember('k', 0, $make)['n']);
        self::assertSame(2, $cache->last('k')['n']);
        self::assertNull($cache->last('other'));
    }

    public function testAFailureIsNotStored(): void
    {
        $cache = new Cache($this->folder);
        try {
            $cache->remember('k', 60, static fn (): array => throw new RuntimeException('down'));
            self::fail('The failure must reach the caller');
        } catch (RuntimeException) {
            self::assertSame(5, $cache->remember('k', 60, static fn (): int => 5));
        }
    }

    public function testWhatNobodyReadsIsCleared(): void
    {
        $cache = new Cache($this->folder);
        $cache->remember('old', 60, static fn (): int => 1);
        foreach (glob("$this->folder/*") ?: [] as $file) {
            touch($file, time() - 90_000);
        }
        $cache->remember('new', 60, static fn (): int => 2);
        $cache->sweep();
        self::assertSame([null, 2], [$cache->last('old'), $cache->last('new')]);
        self::assertCount(2, glob("$this->folder/*") ?: [], 'The new value and its lock');
    }

    public function testADamagedFileOrAReadOnlyFolderOnlyCostsTime(): void
    {
        $cache = new Cache($this->folder);
        file_put_contents("$this->folder/" . hash('sha256', 'k') . '.json', '{"at":');
        self::assertSame(1, $cache->remember('k', 60, static fn (): int => 1));
        self::assertSame(2, (new Cache("$this->folder/missing"))->remember('k', 60, static fn (): int => 2));
    }
}
