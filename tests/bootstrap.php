<?php

declare(strict_types=1);

defined('SP_ROOT') || define('SP_ROOT', dirname(__DIR__));

require_once SP_ROOT . '/app/version.php';
require_once SP_ROOT . '/app/autoload.php';

// Tests\Db\MigratorTest -> tests/Db/MigratorTest.php
spl_autoload_register(static function (string $class): void {
    if (str_starts_with($class, 'Tests\\') && is_file($file = __DIR__ . '/' . strtr(substr($class, 6), '\\', '/') . '.php')) {
        require $file;
    }
});
