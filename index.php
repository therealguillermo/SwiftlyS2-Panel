<?php

declare(strict_types=1);

use App\Core\{App, Config};
use App\Core\Http\Request;

// PHP's own web server, for development: `php -S localhost:8000 index.php`. It hands out only what a host would.
if (PHP_SAPI === 'cli-server') {
    $file = (string) parse_url((string) $_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (preg_match('#^/(assets|uploads|modules/[a-z0-9]+/public)/#', $file) && !str_contains($file, '..') && !str_ends_with(strtolower($file), '.php') && is_file(__DIR__ . $file)) {
        return false;
    }
    if (preg_match('#^/install(/|/index\.php)?$#D', $file)) {
        $_SERVER['SCRIPT_NAME'] = '/install/index.php';
        require __DIR__ . '/install/index.php';

        return true;
    }
    if ($file === '/cron.php') {
        $_SERVER['SCRIPT_NAME'] = $file;
        require __DIR__ . $file;

        return true;
    }
    if (!str_ends_with((string) $_SERVER['SCRIPT_NAME'], '/index.php')) {
        $_SERVER['SCRIPT_NAME'] = '/index.php'; // as a router script, PHP puts the requested path here
    }
}

const SP_ROOT = __DIR__;

require SP_ROOT . '/app/bootstrap.php';

$config = Config::load(SP_ROOT . '/config/config.php');
if ($config === null) {
    header('Location: ' . Request::baseOf($_SERVER) . '/install/index.php', true, 302);
    exit;
}

$app = new App($config, Request::fromGlobals());
$app->handle()->send();
$app->afterResponse();
