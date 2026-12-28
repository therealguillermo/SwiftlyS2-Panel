<?php

declare(strict_types=1);

defined('SP_ROOT') || exit;

if (version_compare(PHP_VERSION, '8.3.0', '<')) {
    http_response_code(500);
    exit('SwiftlyS2 Panel needs PHP 8.3 or later. This host runs PHP ' . PHP_VERSION . '.');
}

// The updater is replacing files. It takes seconds; one that was cut off does not keep the site closed.
if ((int) @filemtime(SP_ROOT . '/storage/locks/maintenance') > time() - 300) {
    http_response_code(503);
    header('Retry-After: 30');
    exit('The site is being updated. Please try again in half a minute.');
}

error_reporting(E_ALL);
ini_set('display_errors', '0'); // errors go to the log, never to a visitor
date_default_timezone_set('UTC');
mb_internal_encoding('UTF-8');

set_error_handler(static function (int $level, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $level)) {
        return false; // silenced with @
    }
    throw new ErrorException($message, 0, $level, $file, $line);
});

require SP_ROOT . '/app/version.php';
require SP_ROOT . '/app/autoload.php';

foreach (['logs', 'sessions', 'locks', 'cache'] as $folder) {
    is_dir(SP_ROOT . "/storage/$folder") || @mkdir(SP_ROOT . "/storage/$folder", 0755, true);
}
unset($folder);
