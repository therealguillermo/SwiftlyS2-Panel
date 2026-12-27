<?php

declare(strict_types=1);

namespace Tests\Query;

use App\Core\Query\A2S;
use PHPUnit\Framework\TestCase;

final class A2STest extends TestCase
{
    public function testAnswersTheChallengeAndDoesNotWaitLongForASilentServer(): void
    {
        $server = proc_open([PHP_BINARY, __DIR__ . '/../fixtures/a2s-server.php'], [1 => ['pipe', 'w']], $pipes);
        self::assertIsResource($server);
        $silent = stream_socket_server('udp://127.0.0.1:0', $code, $error, STREAM_SERVER_BIND);
        self::assertIsResource($silent);
        try {
            $up = trim((string) fgets($pipes[1]));
            $start = microtime(true);
            $answers = (new A2S())->info([$up, (string) stream_socket_get_name($silent, false)], 0.5);
            self::assertLessThan(1.5, microtime(true) - $start);
            self::assertSame([$up => ['name' => 'Karma 1v1', 'map' => 'awp_lego_2', 'players' => 8, 'max' => 16, 'bots' => 2]], $answers);
        } finally {
            proc_terminate($server);
            proc_close($server);
        }
    }

    public function testATruncatedOrForeignPacketIsNoAnswer(): void
    {
        foreach (['', "\xFF\xFF\xFF\xFFI", "\xFF\xFF\xFF\xFFI\x11name\0map\0", "\xFF\xFF\xFF\xFFI\x11a\0b\0c\0d\0\1\2", 'HTTP/1.1 400'] as $packet) {
            self::assertNull(A2S::parse($packet));
        }
    }
}
