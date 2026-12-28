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
     * @throws RuntimeException when there is no answer, or one that is not 200; its code is then the HTTP status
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
            throw new RuntimeException("$host did not answer" . ($status ? " (HTTP $status)." : ": $error."), $status);
        }

        return $answer;
    }

    /**
     * Saves a file, following redirects to other HTTPS addresses, as GitHub's downloads need. Only with cURL.
     *
     * @param non-empty-string $url
     * @return string the start of the file, at most 1000 bytes
     * @throws RuntimeException
     */
    public function download(string $url, string $file, int $mostBytes): string
    {
        $handle = @fopen($file, 'wb');
        if ($handle === false) {
            throw new RuntimeException("$file cannot be written.");
        }
        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => $url,
            CURLOPT_FILE => $handle,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 120,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 5,
            CURLOPT_USERAGENT => 'SwiftlyS2-Panel',
            CURLOPT_NOPROGRESS => false,
            CURLOPT_XFERINFOFUNCTION => static fn (mixed $c, int $total, int $now): int => (int) ($now > $mostBytes || $total > $mostBytes),
        ]);
        $ok = curl_exec($curl);
        [$status, $error] = [curl_getinfo($curl, CURLINFO_RESPONSE_CODE), curl_error($curl)];
        fclose($handle);
        if ($ok === false || $status !== 200) {
            @unlink($file);
            throw new RuntimeException(parse_url($url, PHP_URL_HOST) . ($error !== '' ? ": $error." : " did not answer (HTTP $status)."), $status);
        }

        return (string) file_get_contents($file, length: 1000);
    }
}
