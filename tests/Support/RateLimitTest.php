<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Core\Http\HttpException;
use App\Core\Support\RateLimit;
use PHPUnit\Framework\TestCase;

final class RateLimitTest extends TestCase
{
    private string $folder;

    protected function setUp(): void
    {
        $this->folder = sys_get_temp_dir() . '/sp-limit-' . bin2hex(random_bytes(6));
        mkdir($this->folder);
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), glob("$this->folder/*") ?: []);
        rmdir($this->folder);
    }

    private function passes(string $what, string $who, int $seconds = 60): bool
    {
        try {
            (new RateLimit($this->folder))->check($what, $who, 2, $seconds);

            return true;
        } catch (HttpException $e) {
            self::assertSame(429, $e->status);

            return false;
        }
    }

    public function testEachVisitorHasACountOfTheirOwn(): void
    {
        self::assertSame(
            [true, true, false],
            [$this->passes('search', '88.106.12.9'), $this->passes('search', '88.106.12.9'), $this->passes('search', '88.106.12.9')],
        );
        self::assertTrue($this->passes('search', '88.106.12.10'));
        self::assertTrue($this->passes('sign-in', '88.106.12.9'));
        self::assertTrue($this->passes('search', '88.106.12.9', 0), 'It starts again when the time is over');
    }

    public function testOneIpv6NetworkIsOneVisitor(): void
    {
        self::assertTrue($this->passes('search', '2001:db8:1:2::1'));
        self::assertTrue($this->passes('search', '2001:db8:1:2:ffff::2'));
        self::assertFalse($this->passes('search', '2001:db8:1:2:aaaa::3'));
        self::assertTrue($this->passes('search', '2001:db8:1:3::1'));
    }

    public function testAFolderThatCannotBeWrittenStopsNobody(): void
    {
        rmdir($this->folder);
        self::assertSame([true, true, true], [$this->passes('search', 'x'), $this->passes('search', 'x'), $this->passes('search', 'x')]);
        mkdir($this->folder);
    }
}
