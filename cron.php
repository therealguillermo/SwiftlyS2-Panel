<?php

declare(strict_types=1);

use App\Core\{App, Config};
use App\Core\Http\Request;

/*
 * For a host with cron, every five minutes. Either of:
 *   php /path/to/panel/cron.php
 *   curl -s "https://panel.example.com/cron.php?key=…"   (Admin -> Settings shows the address)
 * Without it, visitors' requests do the same work; see docs/POC.md §14.
 */

defined('SP_ROOT') || define('SP_ROOT', __DIR__);

require_once SP_ROOT . '/app/bootstrap.php';

header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');
$config = Config::load(SP_ROOT . '/config/config.php');
if ($config === null) {
    http_response_code(503);
    exit("The panel is not installed yet.\n");
}
ignore_user_abort(true);
$key = $_GET['key'] ?? '';
try {
    $ran = (new App($config, Request::fromGlobals()))->cron(PHP_SAPI === 'cli' ? null : (is_string($key) ? $key : ''));
} catch (Throwable $e) {
    (new App\Core\Support\Log(SP_ROOT . '/storage/logs'))->error('cron.php', $e);
    http_response_code(500);
    exit("It failed. The reason is in storage/logs.\n");
}
if ($ran === null) {
    http_response_code(403);
    exit("The key is wrong.\n");
}
foreach ($ran as $task => $status) {
    echo "$task: $status\n";
}
echo $ran === [] ? "Nothing was due.\n" : '';
