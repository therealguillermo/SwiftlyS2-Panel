<?php

declare(strict_types=1);

namespace App\Core\Query;

defined('SP_ROOT') || exit;

/**
 * Asks game servers for A2S_INFO over UDP, all at once (POC §13). A server that does not answer in time is left out:
 * the host may block UDP, so silence does not mean that the server is down.
 */
class A2S
{
    private const string REQUEST = "\xFF\xFF\xFF\xFFTSource Engine Query\0";

    /**
     * @param list<string> $addresses '1.2.3.4:27015'
     * @return array<string, array{name: string, map: string, players: int, max: int, bots: int}> by address
     */
    public function info(array $addresses, float $timeout = 1.0): array
    {
        $sockets = [];
        foreach (array_unique($addresses) as $address) {
            $socket = @stream_socket_client("udp://$address", $code, $error, $timeout);
            if ($socket !== false) {
                stream_set_blocking($socket, false);
                @fwrite($socket, self::REQUEST);
                $sockets[$address] = $socket;
            }
        }
        $answers = [];
        $challenged = [];
        $until = microtime(true) + $timeout;
        while ($sockets !== [] && ($left = $until - microtime(true)) > 0) {
            $read = $sockets;
            $none = null;
            if (!@stream_select($read, $none, $none, 0, (int) min(999_999, $left * 1e6))) {
                break;
            }
            foreach ($read as $address => $socket) {
                $packet = (string) @fread($socket, 4096);
                if (str_starts_with($packet, "\xFF\xFF\xFF\xFFA") && strlen($packet) >= 9 && !isset($challenged[$address])) {
                    $challenged[$address] = true; // once, so that a server cannot keep us asking
                    @fwrite($socket, self::REQUEST . substr($packet, 5, 4));
                    continue;
                }
                $info = self::parse($packet);
                if ($info !== null) {
                    $answers[$address] = $info;
                }
                fclose($socket);
                unset($sockets[$address]);
            }
        }
        array_map(fclose(...), $sockets);

        return $answers;
    }

    /** @return array{name: string, map: string, players: int, max: int, bots: int}|null */
    public static function parse(string $packet): ?array
    {
        if (!str_starts_with($packet, "\xFF\xFF\xFF\xFFI")) {
            return null;
        }
        // Header, protocol, then name, map, folder and game, each ended by a zero byte.
        $parts = explode("\0", substr($packet, 6), 5);
        if (count($parts) < 5 || strlen($parts[4]) < 5) {
            return null;
        }
        [$players, $max, $bots] = [ord($parts[4][2]), ord($parts[4][3]), ord($parts[4][4])];

        // The player count includes the bots.
        return ['name' => mb_scrub($parts[0]), 'map' => mb_scrub($parts[1]), 'players' => max(0, $players - $bots), 'max' => $max, 'bots' => $bots];
    }
}
