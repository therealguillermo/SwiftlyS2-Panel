<?php

declare(strict_types=1);

namespace App\Core\Support;

use RuntimeException;

defined('SP_ROOT') || exit;

/** Outgoing HTTPS through cURL, or PHP's streams where cURL is missing. */
class HttpClient
{
    /**
     * @param non-empty-string $url
     * @param array<string, string> $form sent as a POST when not empty
     * @throws RuntimeException when there is no answer, or one that is not 200
     */
    public function fetch(string $url, array $form = [], int $timeout = 10): string
    {
        $body = http_build_query($form);
        if (function_exists('curl_init')) {
            $curl = curl_init();
            curl_setopt_array($curl, [
                CURLOPT_URL => $url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT => $timeout,
                CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_USERAGENT => 'SwiftlyS2-Panel',
            ] + ($form === [] ? [] : [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body]));
            $answer = curl_exec($curl);
            [$status, $error] = [curl_getinfo($curl, CURLINFO_RESPONSE_CODE), curl_error($curl)];
        } else {
            $answer = @file_get_contents($url, false, stream_context_create(['http' => [
                'method' => $form === [] ? 'GET' : 'POST',
                'header' => "Content-Type: application/x-www-form-urlencoded\r\nUser-Agent: SwiftlyS2-Panel",
                'content' => $body,
                'timeout' => $timeout,
                'follow_location' => 0,
            ]]));
            [$status, $error] = [$answer === false ? 0 : 200, 'no answer'];
        }
        $host = parse_url($url, PHP_URL_HOST); // never the query: it can hold the Steam API key
        if (!is_string($answer) || $status !== 200) {
            throw new RuntimeException("$host did not answer" . ($status ? " (HTTP $status)." : ": $error."));
        }

        return $answer;
    }
}
