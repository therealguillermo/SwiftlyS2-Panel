<?php

declare(strict_types=1);

use App\Core\{App, Config, Installer};
use App\Core\Auth\Session;
use App\Core\Http\{HttpException, Request, Response};
use App\Core\I18n\{Phrase, Translator};
use App\Core\Module\{Manifest, ModuleManager};
use App\Core\Support\{Csrf, Log};
use App\Core\View\{Engine, Raw};

/* Upload the files, open this page, fill it in. It locks itself once config/config.php exists. */

const SP_ROOT = __DIR__ . '/..';

require SP_ROOT . '/app/bootstrap.php';

$request = Request::fromGlobals();
$log = new Log(SP_ROOT . '/storage/logs');
$installer = new Installer(SP_ROOT . '/config/config.php', SP_ROOT . '/storage/locks/migrate.lock', SP_ROOT . '/uploads', $log);
$base = preg_replace('#/install$#D', '', Request::baseOf($request->server)) ?? '';
$views = new Engine(SP_ROOT . '/app/views');
$views->share('e', $views->e(...));
$views->share('base', $base);
$translator = new Translator(SP_ROOT . '/app/lang', $log);
preg_match_all('/[A-Za-z]{2,3}(?:-[A-Za-z0-9]{2,4})?(?=[,;\s]|$)/', $request->header('Accept-Language'), $wanted);
foreach ($wanted[0] as $locale) {
    if (isset($translator->available()[$locale])) {
        $translator->setLocale($locale); // the first of the browser's languages that there is
        break;
    }
}
$views->share('locale', $translator->locale());
$views->share('t', static fn (string|Phrase $key, array $values = []): Raw => new Raw($views->e($translator->get($key, $values))));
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
$modules = [];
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
        $error = $translator->get(Phrase::of($e));
    } catch (Throwable $e) {
        $log->error('installer', $e);
        $error = $translator->get('install.no.reason');
    }
}
// Without plugin databases there is nothing to look at yet.
if ($done && trim($form['plugins']) !== '') {
    try {
        $config = Config::load(SP_ROOT . '/config/config.php') ?? throw new RuntimeException('config/config.php cannot be read.');
        $panel = (new App($config, $request))->container;
        $panel->get(Translator::class)->setLocale($translator->locale());
        $texts = $panel->get(Translator::class)->get(...); // it also knows the texts of modules from elsewhere
        $manager = $panel->get(ModuleManager::class);
        $modules = array_values(array_map(static function (Manifest $m) use ($manager, $texts): array {
            $health = $manager->preview($m->id);

            return ['name' => $texts($m->name), 'status' => $health->status(), 'problems' => array_map($texts, $health->problems())];
        }, $manager->all()));
    } catch (Throwable $e) {
        $log->error('installer', $e); // it is installed all the same; Admin -> Modules shows the checks again
    }
}
$data = ['form' => $form, 'error' => $error, 'modules' => $modules, 'requirements' => $installer->requirements(), 'token' => $done ? '' : $csrf->token()];
(new Response($views->render($done ? 'install/done' : 'install/form', $data), $error === null ? 200 : 422))->send();
