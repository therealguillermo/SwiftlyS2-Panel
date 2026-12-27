<?php

declare(strict_types=1);

use App\Core\Auth\Session;
use App\Core\Http\{HttpException, Request, Response};
use App\Core\Installer;
use App\Core\Support\{Csrf, Log};
use App\Core\View\Engine;

/* Upload the files, open this page, fill it in. It locks itself once config/config.php exists. */

const SP_ROOT = __DIR__ . '/..';

require SP_ROOT . '/app/bootstrap.php';

$request = Request::fromGlobals();
$log = new Log(SP_ROOT . '/storage/logs');
$installer = new Installer(SP_ROOT . '/config/config.php', SP_ROOT . '/storage/locks/migrate.lock', $log);
$base = preg_replace('#/install$#D', '', Request::baseOf($request->server)) ?? '';
$views = new Engine(SP_ROOT . '/app/views');
$views->share('e', $views->e(...));
$views->share('base', $base);
$session = new Session(SP_ROOT . '/storage/sessions', "$base/install/", $request->isHttps());
$csrf = new Csrf($session);

$host = $request->header('Host');
$form = [
    'community' => $request->post('community'),
    'url' => $request->post('url', ($request->isHttps() ? 'https' : 'http') . "://$host$base"),
    'owner' => $request->post('owner'),
    'database' => $request->post('database'),
    'plugins' => $request->post('plugins'),
    'rewrite' => $request->method === 'POST' ? $request->post('rewrite') === '1'
        : PHP_SAPI === 'cli-server' || isset($_SERVER['SP_REWRITE']) || isset($_SERVER['REDIRECT_SP_REWRITE']),
];
$error = null;
$done = false;
if ($installer->isInstalled()) {
    (new Response($views->render('install/locked'), 403))->send();
    exit;
}
if ($request->method === 'POST') {
    try {
        $csrf->check($request);
        $installer->install($form);
        $done = true;
    } catch (InvalidArgumentException | HttpException $e) {
        $error = $e->getMessage();
    } catch (Throwable $e) {
        $log->error('installer', $e);
        $error = 'The installation failed. The reason is in storage/logs.';
    }
}
$data = ['form' => $form, 'error' => $error, 'requirements' => $installer->requirements(), 'token' => $done ? '' : $csrf->token()];
(new Response($views->render($done ? 'install/done' : 'install/form', $data), $error === null ? 200 : 422))->send();
