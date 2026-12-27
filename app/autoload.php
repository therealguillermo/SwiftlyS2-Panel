<?php

declare(strict_types=1);

defined('SP_ROOT') || exit;

/*
 * App\Core\Http\Router      -> app/Core/Http/Router.php
 * Modules\Ranks\Module      -> modules/ranks/Module.php
 * Modules\Ranks\Foo\Bar     -> modules/ranks/src/Foo/Bar.php
 */
spl_autoload_register(static function (string $class): void {
    $parts = explode('\\', $class);
    $file = match (true) {
        $parts[0] === 'App' && count($parts) > 1 => SP_ROOT . '/app/' . implode('/', array_slice($parts, 1)) . '.php',
        $parts[0] === 'Modules' && count($parts) === 3 && $parts[2] === 'Module' => SP_ROOT . '/modules/' . strtolower($parts[1]) . '/Module.php',
        $parts[0] === 'Modules' && count($parts) > 2 => SP_ROOT . '/modules/' . strtolower($parts[1]) . '/src/' . implode('/', array_slice($parts, 2)) . '.php',
        default => null,
    };
    if ($file !== null && is_file($file)) {
        require $file;
    }
});
