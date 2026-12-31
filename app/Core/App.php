<?php

declare(strict_types=1);

namespace App\Core;

use App\Controllers\{AccountController, AuthController, HomeController, PageController, PlayerController, ThemeCssController};
use App\Controllers\Admin\{
    AuditController,
    ContentController,
    DashboardController,
    LayoutController,
    ModulesController,
    RolesController,
    SettingsController,
    ThemeController,
    UpdatesController,
    UsersController,
};
use App\Core\Access\{GamePermissions, Presence, Roles};
use App\Core\Auth\{Authenticator, RememberMe, Session, SteamOpenId, User, Users};
use App\Core\Db\{ConnectionManager, DbException, Migrator, PanelTables};
use App\Core\Http\{HttpException, Request, Response, Router};
use App\Core\I18n\{Phrase, Translator};
use App\Core\Module\{Figure, GameServers, Hooks, ModuleManager, NavEntry, Panel};
use App\Core\Query\A2S;
use App\Core\Schedule\{Scheduler, Task};
use App\Core\Site\{Address, Markup, Pages, Site, Uploads};
use App\Core\Steam\SteamProfiles;
use App\Core\Support\{Cache, Csrf, HttpClient, Lock, Log, RateLimit, SentForms};
use App\Core\Theme\Theme;
use App\Core\Update\{Releases, Updater};
use App\Core\View\{Avatars, Chrome, Engine, Format, Layout, Raw, Text};
use Closure;
use DateTimeZone;
use Throwable;

defined('SP_ROOT') || exit;

/** Builds the services and answers one request (POC §4). */
final class App
{
    public readonly Container $container;

    private readonly Router $router;

    private bool $isBooted = false;

    public function __construct(private readonly Config $config, private readonly Request $request)
    {
        $base = Request::baseOf($request->server);
        $this->router = new Router($base, $config->bool('app.rewrite', true));
        $this->container = $c = new Container();

        $c->set(Config::class, static fn () => $config);
        $c->set(Router::class, fn () => $this->router);
        $c->set(Log::class, static fn () => new Log(SP_ROOT . '/storage/logs'));
        $c->set(Cache::class, static fn () => new Cache(SP_ROOT . '/storage/cache'));
        $c->set(RateLimit::class, static fn () => new RateLimit(SP_ROOT . '/storage/cache'));
        $c->set(A2S::class, static fn () => new A2S());
        $c->set(ConnectionManager::class, static fn () => new ConnectionManager($config));
        $c->set(PanelTables::class, static fn () => new PanelTables($config->string('table_prefix', 'sp_')));
        $c->set(Migrator::class, static fn (Container $c) => new Migrator($c->get(ConnectionManager::class)->panel(), $c->get(PanelTables::class), SP_ROOT . '/storage/locks/migrate.lock'));
        $c->set(Settings::class, static fn (Container $c) => new Settings($c->get(ConnectionManager::class)->panel(), $c->get(PanelTables::class)));
        $c->set(Audit::class, static fn (Container $c) => new Audit($c->get(ConnectionManager::class)->panel(), $c->get(PanelTables::class)));
        $c->set(Hooks::class, static fn (Container $c) => new Hooks(
            static fn (string $module, string $hook, Throwable $e) => $c->get(Log::class)->error("module $module, hook $hook", $e),
        ));
        $c->set(Engine::class, static fn () => new Engine(SP_ROOT . '/app/views'));
        $c->set(Translator::class, static fn (Container $c) => new Translator(SP_ROOT . '/app/lang', $c->get(Log::class)));
        $c->set(HttpClient::class, static fn () => new HttpClient());
        $c->set(SteamOpenId::class, static fn (Container $c) => new SteamOpenId($c->get(HttpClient::class)));
        $c->set(Session::class, static fn () => new Session(SP_ROOT . '/storage/sessions', "$base/", str_starts_with($config->string('app.url'), 'https://')));
        $c->set(RememberMe::class, static fn (Container $c) => new RememberMe($c->get(ConnectionManager::class)->panel(), $c->get(PanelTables::class), "$base/", str_starts_with($config->string('app.url'), 'https://')));
        $c->set(Users::class, static fn (Container $c) => new Users($c->get(ConnectionManager::class)->panel(), $c->get(PanelTables::class)));
        $c->set(SteamProfiles::class, static fn (Container $c) => new SteamProfiles($c->get(ConnectionManager::class)->panel(), $c->get(PanelTables::class), $c->get(Settings::class), $c->get(HttpClient::class)));
        $c->set(Scheduler::class, static fn (Container $c) => new Scheduler($c->get(ConnectionManager::class)->panel(), $c->get(PanelTables::class), $c->get(Hooks::class), $c->get(Log::class), SP_ROOT . '/storage/locks'));
        $c->set(Releases::class, static fn (Container $c) => new Releases($config, $c->get(Settings::class), $c->get(HttpClient::class)));
        $c->set(Updater::class, static fn (Container $c) => new Updater(SP_ROOT, $c->get(HttpClient::class)));
        $c->set(Csrf::class, static fn (Container $c) => new Csrf($c->get(Session::class)));
        $c->set(SentForms::class, static fn (Container $c) => new SentForms($c->get(Session::class)));
        $c->set(Lock::class, static fn () => new Lock(SP_ROOT . '/storage/locks'));
        $c->set(Roles::class, static fn (Container $c) => new Roles($c->get(ConnectionManager::class)->panel(), $c->get(PanelTables::class), $c->get(Hooks::class), $c->get(Log::class)));
        $c->set(Presence::class, static fn (Container $c) => new Presence($c->get(Hooks::class)));
        $c->set(GameServers::class, static fn (Container $c) => new GameServers($c->get(Hooks::class)));
        $c->set(GamePermissions::class, static fn (Container $c) => new GamePermissions($c->get(Hooks::class)));
        $c->set(Authenticator::class, static fn (Container $c) => new Authenticator($c->get(Session::class), $c->get(ConnectionManager::class)->panel(), $c->get(PanelTables::class), $c->get(Roles::class), $c->get(RememberMe::class)));
        $c->set(Format::class, static fn (Container $c) => new Format(new DateTimeZone($c->get(Settings::class)->string('core', 'time_zone', 'UTC'))));
        $c->set(Site::class, static fn (Container $c) => new Site($c->get(Settings::class)));
        $c->set(Pages::class, static fn (Container $c) => new Pages($c->get(ConnectionManager::class)->panel(), $c->get(PanelTables::class)));
        $c->set(Markup::class, fn () => new Markup($this->router));
        $c->set(Uploads::class, static fn () => new Uploads(SP_ROOT . '/uploads'));
        $c->set(Theme::class, static fn (Container $c) => new Theme($c->get(Settings::class), $c->get(Roles::class), $c->get(Site::class), $base));
        $c->set(Layout::class, static fn (Container $c) => new Layout($c->get(Settings::class)));
        $c->set(Chrome::class, static fn (Container $c) => new Chrome($c->get(Hooks::class), $c->get(ModuleManager::class), $c->get(Layout::class), $c->get(Router::class), $c->get(Authenticator::class), $c->get(Engine::class), $c->get(Log::class)));
        $c->set(ModuleManager::class, static fn (Container $c) => new ModuleManager(
            SP_ROOT . '/modules',
            $c->get(ConnectionManager::class)->panel(),
            $c->get(PanelTables::class),
            $c->get(Settings::class),
            $c->get(ConnectionManager::class),
            $c->get(Migrator::class),
            $c->get(Hooks::class),
            $c->get(Engine::class),
            $c->get(Translator::class),
            $c->get(Log::class),
        ));
    }

    public function handle(): Response
    {
        $response = $this->respond();
        if (!str_contains($response->body, '<!--avatar:')) {
            return $response;
        }
        try {
            return new Response(
                (new Avatars($this->container->get(SteamProfiles::class)))->fill($response->body),
                $response->status,
                $response->headers,
            );
        } catch (Throwable $e) {
            $this->container->get(Log::class)->error('avatars', $e);

            return $response; // with initials
        }
    }

    /** After the page is sent: the visitor does not wait for it where the host can end the request first. */
    public function afterResponse(): void
    {
        if (!$this->isBooted) {
            return;
        }
        try {
            $this->request->isSafe() ? $this->runTasks() : $this->announceChanges();
        } catch (Throwable $e) {
            $this->container->get(Log::class)->error('after the response', $e);
        }
    }

    private function runTasks(): void
    {
        $scheduler = $this->container->get(Scheduler::class);
        if ($scheduler->wantsVisitor()) {
            $this->endRequest();
            $scheduler->run(5);
        }
    }

    private function announceChanges(): void
    {
        $changes = $this->container->get(Audit::class)->takeNew();
        // After an update the files are the new version's, and what is loaded is the old one's.
        if ($changes === [] || in_array('panel.update', array_column($changes, 'action'), true)) {
            return;
        }
        $this->endRequest();
        foreach ($changes as $change) {
            $this->container->get(Hooks::class)->collect('changed', $change);
        }
    }

    private function endRequest(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close(); // or the visitor's next page would wait for it
        }
        ignore_user_abort(true);
        function_exists('fastcgi_finish_request') ? fastcgi_finish_request() : flush();
    }

    /**
     * For cron.php.
     *
     * @return array<string, string>|null what ran; null when the key is wrong
     */
    public function cron(?string $key): ?array
    {
        $this->boot();
        $wanted = $this->container->get(Settings::class)->string('core', 'cron_key');
        if ($key !== null && ($wanted === '' || !hash_equals($wanted, $key))) {
            return null;
        }
        $scheduler = $this->container->get(Scheduler::class);
        $scheduler->markExternal();

        return $scheduler->run(50);
    }

    private function boot(): void
    {
        $this->container->get(Migrator::class)->migrate(Migrator::CORE, SP_ROOT . '/app/migrations');
        $this->container->get(Translator::class)->setLocale($this->container->get(Settings::class)->string('core', 'locale', 'en'));
        $this->coreRoutes();
        $this->container->get(ModuleManager::class)->boot($this->container, $this->router);
        $this->coreContent();
        $this->coreTasks();
        $this->isBooted = true;
    }

    private function respond(): Response
    {
        try {
            $this->boot();
            $this->shareWithViews();

            [$route, $params] = $this->router->match($this->request);
            if (!$this->request->isSafe()) {
                $this->container->get(Csrf::class)->check($this->request);
            }
            if ($route->permission !== null) {
                $this->require($route->permission);
            }

            return $this->request->isSafe() ? ($route->handler)($this->request, $params) : $this->once($route->handler, $params);
        } catch (HttpException $e) {
            return $this->errorPage($e->status, $e->getMessage(), $e->permission);
        } catch (DbException $e) {
            // An outage says so, with a status that keeps search engines and monitors from storing it as the page.
            $this->container->get(Log::class)->error($this->request->path, $e);

            return $this->errorPage(503, 'error.database');
        } catch (Throwable $e) {
            $this->container->get(Log::class)->error($this->request->path, $e);

            return $this->errorPage(500, 'error.internal');
        }
    }

    /**
     * @param Closure(Request, array<string, string>): Response $handler
     * @param array<string, string> $params
     */
    private function once(Closure $handler, array $params): Response
    {
        $forms = $this->container->get(SentForms::class);
        $earlier = $forms->earlier($this->request);
        if ($earlier === null) {
            $response = $handler($this->request, $params);
            $forms->remember($this->request, $response);

            return $response;
        }
        // After a double click nobody has seen the first answer's message yet, so that one stays.
        $session = $this->container->get(Session::class);
        if ($session->get('flash') === null) {
            $session->set('flash', ['message' => $this->container->get(Translator::class)->get('form.again'), 'tone' => 'info']);
        }

        return $earlier;
    }

    private function require(string $permission): void
    {
        if (!$this->container->get(Authenticator::class)->user()->can($permission)) {
            throw HttpException::forbidden($permission);
        }
    }

    private function coreRoutes(): void
    {
        $r = $this->router;
        $c = $this->container;
        $r->get('home', '/', static fn (Request $q, array $p) => (new HomeController($c))->show());
        $r->get('theme.css', '/theme.css', static fn (Request $q, array $p) => (new ThemeCssController($c))->show($q));
        $r->get('players', '/players', static fn (Request $q, array $p) => (new PlayerController($c))->search($q));
        $r->get('player', '/player/{steamid}', static fn (Request $q, array $p) => (new PlayerController($c))->show($q, $p['steamid']));
        $r->get('auth.steam', '/auth/steam', static fn (Request $q, array $p) => (new AuthController($c))->start($q));
        $r->get('auth.callback', '/auth/steam/callback', static fn (Request $q, array $p) => (new AuthController($c))->callback($q));
        $r->post('auth.logout', '/logout', static fn (Request $q, array $p) => (new AuthController($c))->signOut());

        $r->get('account', '/account', static fn (Request $q, array $p) => (new AccountController($c))->show());
        $r->post('account.save', '/account', static fn (Request $q, array $p) => (new AccountController($c))->save($q), 'profile.edit');
        $r->post('account.forget', '/account/devices', static fn (Request $q, array $p) => (new AccountController($c))->forget($q));

        $r->get('admin', '/admin', static fn (Request $q, array $p) => (new DashboardController($c))->show());
        $r->get('admin.modules', '/admin/modules', static fn (Request $q, array $p) => (new ModulesController($c))->show(), 'panel.modules');
        $r->post('admin.modules.toggle', '/admin/modules/{id:[a-z0-9]+}', static fn (Request $q, array $p) => (new ModulesController($c))->toggle($q, $p['id']), 'panel.modules');
        $r->get('admin.modules.settings', '/admin/modules/{id:[a-z0-9]+}/settings', static fn (Request $q, array $p) => (new ModulesController($c))->settings($p['id']), 'panel.modules');
        $r->post('admin.modules.settings.save', '/admin/modules/{id:[a-z0-9]+}/settings', static fn (Request $q, array $p) => (new ModulesController($c))->saveSettings($q, $p['id']), 'panel.modules');
        $r->get('admin.roles', '/admin/roles', static fn (Request $q, array $p) => (new RolesController($c))->show($q), 'panel.roles');
        $r->post('admin.roles.save', '/admin/roles', static fn (Request $q, array $p) => (new RolesController($c))->save($q), 'panel.roles');
        $r->post('admin.roles.delete', '/admin/roles/delete', static fn (Request $q, array $p) => (new RolesController($c))->delete($q), 'panel.roles');
        $r->get('admin.users', '/admin/users', static fn (Request $q, array $p) => (new UsersController($c))->index($q), 'panel.users');
        $r->post('admin.users.add', '/admin/users', static fn (Request $q, array $p) => (new UsersController($c))->add($q), 'panel.users');
        $r->get('admin.user', '/admin/users/{id:\d+}', static fn (Request $q, array $p) => (new UsersController($c))->show((int) $p['id']), 'panel.users');
        $r->post('admin.user.grant', '/admin/users/{id:\d+}/roles', static fn (Request $q, array $p) => (new UsersController($c))->grant($q, (int) $p['id']), 'panel.users');
        $r->post('admin.user.revoke', '/admin/users/{id:\d+}/roles/remove', static fn (Request $q, array $p) => (new UsersController($c))->revoke($q, (int) $p['id']), 'panel.users');
        $r->post('admin.user.lock', '/admin/users/{id:\d+}/lock', static fn (Request $q, array $p) => (new UsersController($c))->lock($q, (int) $p['id']), 'panel.users');
        $r->get('admin.updates', '/admin/updates', static fn (Request $q, array $p) => (new UpdatesController($c))->show(), 'panel.update');
        $r->post('admin.updates.check', '/admin/updates/check', static fn (Request $q, array $p) => (new UpdatesController($c))->check(), 'panel.update');
        $r->post('admin.updates.apply', '/admin/updates', static fn (Request $q, array $p) => (new UpdatesController($c))->apply($q), 'panel.update');
        $r->get('admin.theme', '/admin/theme', static fn (Request $q, array $p) => (new ThemeController($c))->show(), 'panel.theme');
        $r->post('admin.theme.save', '/admin/theme', static fn (Request $q, array $p) => (new ThemeController($c))->save($q), 'panel.theme');
        $r->get('admin.layout', '/admin/layout', static fn (Request $q, array $p) => (new LayoutController($c))->show(), 'panel.layout');
        $r->post('admin.layout.save', '/admin/layout', static fn (Request $q, array $p) => (new LayoutController($c))->save($q), 'panel.layout');
        $r->get('page', '/page/{slug:[a-z0-9-]+}', static fn (Request $q, array $p) => (new PageController($c))->show($p['slug']));
        $r->get('admin.content', '/admin/content', static fn (Request $q, array $p) => (new ContentController($c))->show(), 'panel.content');
        $r->post('admin.content.save', '/admin/content', static fn (Request $q, array $p) => (new ContentController($c))->save($q), 'panel.content');
        $r->post('admin.content.link', '/admin/content/links', static fn (Request $q, array $p) => (new ContentController($c))->saveLink($q), 'panel.content');
        $r->get('admin.content.page', '/admin/content/pages/{id:new|\d+}', static fn (Request $q, array $p) => (new ContentController($c))->page($p['id']), 'panel.content');
        $r->post('admin.content.page.save', '/admin/content/pages/{id:new|\d+}', static fn (Request $q, array $p) => (new ContentController($c))->savePage($q, $p['id']), 'panel.content');
        $r->post('admin.content.page.delete', '/admin/content/pages/{id:\d+}/delete', static fn (Request $q, array $p) => (new ContentController($c))->deletePage($q, (int) $p['id']), 'panel.content');
        $r->get('admin.settings', '/admin/settings', static fn (Request $q, array $p) => (new SettingsController($c))->show(), 'panel.settings');
        $r->post('admin.settings.save', '/admin/settings', static fn (Request $q, array $p) => (new SettingsController($c))->save($q), 'panel.settings');
        $r->get('admin.audit', '/admin/audit', static fn (Request $q, array $p) => (new AuditController($c))->show($q), 'panel.audit');
    }

    /** What core adds to its own hooks. The owner's pages and links join the menus and the home page as a module's would, so the layout arranges them too. */
    private function coreContent(): void
    {
        $c = $this->container;
        $hooks = $c->get(Hooks::class);
        $hooks->on('admin.figures', static fn (): Figure => new Figure('core.users', 'figure.users', static function () use ($c): int {
            $db = $c->get(ConnectionManager::class)->panel();

            return (int) $db->value("SELECT COUNT(*) FROM {$db->quote($c->get(PanelTables::class)->name('users'))}");
        }, 'person-vcard'), 40);
        foreach ($c->get(Pages::class)->all() as $page) {
            $title = new Text($page['title']);
            if ($page['menu'] !== '') {
                $hooks->on(
                    "nav.$page[menu]",
                    fn (): NavEntry => new NavEntry(
                        "page.$page[id]",
                        $title,
                        $this->router->url('page', ['slug' => $page['slug']]),
                        $page['icon'] ?: 'file-text-fill',
                        200,
                    ),
                    200,
                );
            }
            if ($page['home'] !== '') {
                $hooks->on(HomeController::GROUP, static fn (): Panel => new Panel("page.$page[id]", $title, static fn (): Raw => $c->get(Engine::class)->partial('partials/own', [
                    'page' => $page,
                    'body' => $c->get(Markup::class)->render($c->get(Pages::class)->find($page['id'])['body'] ?? ''),
                ]), $page['home']), 200);
            }
        }
        foreach ($c->get(Pages::class)->links() as $link) {
            $hooks->on(
                "nav.$link[area]",
                fn (): NavEntry => new NavEntry(
                    "link.$link[id]",
                    new Text($link['label']),
                    Address::url($link['url'], $this->router),
                    $link['icon'] ?: 'link-45deg',
                    210,
                    opensNewTab: $link['newTab'],
                ),
                210,
            );
        }
    }

    /** What core repeats by itself; modules add theirs to the same hook. */
    private function coreTasks(): void
    {
        $c = $this->container;
        $hooks = $c->get(Hooks::class);
        $hooks->on('cron', static fn (): Task => new Task('core.devices', 86_400, static fn () => $c->get(RememberMe::class)->sweep()));
        if ($c->get(SteamProfiles::class)->hasKey()) {
            $hooks->on('cron', static fn (): Task => new Task('steam.profiles', 300, static fn () => $c->get(SteamProfiles::class)->refreshOldest()));
        }
        if ($c->get(Releases::class)->repository() !== null) {
            $hooks->on('cron', static fn (): Task => new Task('core.updates', 43_200, static fn () => $c->get(Releases::class)->check()));
        }
        // Before the plugins' tables: this is the name they have now.
        $hooks->on('player.name', static fn (array $ids): array => $c->get(SteamProfiles::class)->names($ids), 10);
    }

    private function shareWithViews(): void
    {
        $c = $this->container;
        $views = $c->get(Engine::class);
        $settings = $c->get(Settings::class);
        $user = $c->get(Authenticator::class)->user();
        if ($user->locale !== null) {
            $c->get(Translator::class)->setLocale($user->locale);
        }
        // $e escapes; $t translates and escapes. Printing anything else in a template is a bug.
        $views->share('e', $views->e(...));
        $views->share('t', static function (string|Text|Phrase $key, array $values = []) use ($c, $views): Raw {
            if ($key instanceof Text) {
                return new Raw($views->e($key->value));
            }
            $values = array_map(static fn (mixed $v): mixed => $v instanceof Raw ? $v->plain() : $v, $values); // it is escaped as a whole

            return new Raw($views->e($c->get(Translator::class)->get($key, $values)));
        });
        $views->share('url', $this->router->url(...));
        $views->share('asset', fn (string $file): string => $this->router->asset($file) . '?v=' . SP_VERSION);
        $views->share('getForm', fn (string $route, array $params = [], string $class = ''): Raw => $this->router->getForm($route, $params, $class));
        $views->share('fmt', $c->get(Format::class));
        $views->share('user', $user);
        $views->share('chrome', $c->get(Chrome::class));
        $views->share('layout', $c->get(Layout::class));
        $views->share('locale', $c->get(Translator::class)->locale());
        $views->share('community', $settings->string('core', 'community', 'SwiftlyS2'));
        $views->share('site', $c->get(Site::class)->all());
        $views->share('themeUrl', $this->router->url('theme.css', [], ['v' => $c->get(Theme::class)->hash()]));
        $views->share(
            'csrf',
            static fn (): Raw => new Raw(
                '<input type="hidden" name="' . Csrf::FIELD . '" value="' . $c->get(Csrf::class)->token() . '">'
                . '<input type="hidden" name="' . SentForms::FIELD . '" value="' . $c->get(SentForms::class)->id() . '">',
            ),
        );
        // A form answers with a redirect, and the message is for the page after it.
        $views->share('flash', $user->isGuest() || !$this->request->isSafe() ? null : $c->get(Session::class)->pull('flash'));
    }

    /** With the site's chrome when it can be drawn, otherwise on its own. */
    private function errorPage(int $status, string $message, ?string $permission = null): Response
    {
        $data = ['status' => $status, 'message' => $this->container->get(Translator::class)->get($message), 'permission' => $permission];
        $views = $this->container->get(Engine::class);
        if ($status < 500) {
            try {
                return new Response($views->render('pages/error', $data), $status);
            } catch (Throwable $e) {
                $this->container->get(Log::class)->error('error page', $e);
            }
        }

        return new Response(
            $views->render(
                'pages/error-bare',
                $data + ['locale' => $this->container->get(Translator::class)->locale(), 'asset' => $this->router->asset(...), 'e' => $views->e(...)],
            ),
            $status,
        );
    }
}
