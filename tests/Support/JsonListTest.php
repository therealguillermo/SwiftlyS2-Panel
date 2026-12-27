<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Core\Support\JsonList;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class JsonListTest extends TestCase
{
    public function testGivesWhatJsonDecodeGives(): void
    {
        $list = [['name' => 'a "quoted" } name', 'path' => 'C:\\'], ['deep' => ['x' => [['y' => '{[']]], 'empty' => (object) []], ['ünï' => null]];
        foreach ([0, JSON_PRETTY_PRINT, JSON_UNESCAPED_UNICODE] as $flags) {
            $json = " \n" . json_encode($list, $flags | JSON_THROW_ON_ERROR);
            self::assertSame(json_decode($json, true), iterator_to_array(JsonList::each($json)));
        }
        self::assertSame([], iterator_to_array(JsonList::each('[ ]')));
    }

    /** @return iterable<array{string}> */
    public static function damaged(): iterable
    {
        yield 'nothing' => [''];
        yield 'a page in its place' => ['<html>'];
        yield 'an object' => ['{"a":1}'];
        yield 'cut in a string' => ['[{"a":"b'];
        yield 'cut after an escape' => ['[{"a":"b\\'];
        yield 'cut between objects' => ['[{"a":1},'];
        yield 'numbers' => ['[1,2]'];
        yield 'broken object' => ['[{"a":}]'];
    }

    #[DataProvider('damaged')]
    public function testADamagedListIsRefused(string $json): void
    {
        $this->expectException(InvalidArgumentException::class);
        iterator_to_array(JsonList::each($json));
    }
}
