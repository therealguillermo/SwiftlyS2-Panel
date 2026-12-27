<?php

declare(strict_types=1);

// A game server for one test: asks for the challenge first, as CS2 does, then answers A2S_INFO.
$socket = stream_socket_server('udp://127.0.0.1:0', $code, $error, STREAM_SERVER_BIND) ?: exit(1);
echo stream_socket_get_name($socket, false), "\n";
stream_set_timeout($socket, 5);
for ($i = 0; $i < 2; $i++) {
    $packet = (string) stream_socket_recvfrom($socket, 1400, 0, $peer);
    stream_socket_sendto($socket, str_ends_with($packet, 'abcd')
        ? "\xFF\xFF\xFF\xFFI\x11Karma 1v1\0awp_lego_2\0csgo\0Counter-Strike 2\0" . pack('v', 730) . "\x0A\x10\x02dl\0\1"
        : "\xFF\xFF\xFF\xFFAabcd", 0, (string) $peer);
}
