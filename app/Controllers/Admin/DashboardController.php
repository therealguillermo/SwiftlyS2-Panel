<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\{Audit, Config};
use App\Core\Db\ConnectionManager;
use App\Core\Http\{HttpException, Response};
use App\Core\Module\ModuleManager;
use App\Core\Schedule\Scheduler;
use App\Core\Support\Log;
use App\Core\Update\Releases;
use App\Core\View\Chrome;
use Throwable;

defined('SP_ROOT') || exit;

/** What the panel runs on and whether it is well. Versions and connections only for panel.settings. */
final class DashboardController extends Controller
{
    public const string FIGURES = 'admin.figures';
    private const int LATEST = 8;

    public function show(): Response
    {
        if (!$this->user()->isStaff()) {
            throw HttpException::forbidden('panel.settings');
        }
        $detailed = $this->user()->can('panel.settings');

        return $this->view('admin/dashboard', [
            'figures' => $this->c->get(Chrome::class)->figures(self::FIGURES),
            'modules' => $this->user()->can('panel.modules') ? ModulesController::overview($this->c->get(ModuleManager::class)) : [],
            'latest' => $this->user()->can('panel.audit') ? $this->c->get(Audit::class)->latest(self::LATEST) : [],
            'panels' => $this->c->get(Chrome::class)->panels('admin.dashboard'),
            'checks' => $detailed ? $this->checks() : [],
            'connections' => $detailed ? $this->connections() : [],
        ]);
    }

    /** @return list<array{level: string, title: string, detail: string}> */
    private function checks(): array
    {
        $check = static fn (string $level, string $title, string $detail = ''): array => compact('level', 'title', 'detail');
        $checks = [$check('ok', 'PHP ' . PHP_VERSION, 'Minimum 8.3')];
        $storage = array_filter(['logs', 'sessions', 'locks', 'cache'], static fn (string $d): bool => !is_writable(SP_ROOT . "/storage/$d"));
        $checks[] = $storage === []
            ? $check('ok', 'storage/ is writable', 'logs, sessions, locks, cache')
            : $check('fail', 'storage/ is not writable', 'Make these writable: ' . implode(', ', $storage));
        $checks[] = is_dir(SP_ROOT . '/install')
            ? $check('warn', 'install/ still exists', 'It is locked, but delete it over SFTP: it should not stay online.')
            : $check('ok', 'install/ is deleted');
        $checks[] = str_starts_with($this->c->get(Config::class)->string('app.url'), 'https://')
            ? $check('ok', 'The panel uses HTTPS')
            : $check('warn', 'The panel does not use HTTPS', 'Sessions can be read on the way. Set up a certificate, then change app.url in config/config.php.');
        $newer = $this->c->get(Releases::class)->newer();
        if ($newer !== null) {
            $checks[] = $check('warn', $this->phrase('update.available', ['version' => $newer->version]), $this->phrase('update.where'));
        }
        $failed = array_keys(array_filter($this->c->get(Scheduler::class)->overview(), static fn (array $t): bool => $t['status'] === 'failed'));
        $checks[] = $failed === []
            ? $check('ok', $this->phrase('tasks.ok'), $this->phrase($this->c->get(Scheduler::class)->isExternal() ? 'tasks.cron' : 'tasks.visitors'))
            : $check('warn', $this->phrase('tasks.failed', ['tasks' => implode(', ', $failed)]), $this->phrase('tasks.failed.note'));
        foreach ($this->c->get(ModuleManager::class)->failed() as $id => $reason) {
            $checks[] = $check('fail', "Module $id is enabled but not running", $reason);
        }

        return $checks;
    }

    /** @return list<array{name: string, version: ?string, ms: int}> */
    private function connections(): array
    {
        $manager = $this->c->get(ConnectionManager::class);
        $rows = [];
        foreach ($manager->names() as $name) {
            $start = hrtime(true);
            try {
                $version = $manager->get($name)->serverVersion();
            } catch (Throwable $e) {
                $this->c->get(Log::class)->error("connection $name", $e);
                $version = null;
            }
            $rows[] = ['name' => $name, 'version' => $version, 'ms' => (int) round((hrtime(true) - $start) / 1e6)];
        }

        return $rows;
    }
}
