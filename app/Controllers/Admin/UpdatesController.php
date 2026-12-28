<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Http\{Request, Response};
use App\Core\Support\Log;
use App\Core\Update\{Releases, UpdateException, Updater};
use RuntimeException;

defined('SP_ROOT') || exit;

final class UpdatesController extends Controller
{
    public function show(): Response
    {
        $releases = $this->c->get(Releases::class);

        return $this->view('admin/updates', [
            'repository' => $releases->repository(),
            'newer' => $releases->newer(),
            'checkedAt' => $releases->checkedAt(),
            'obstacle' => $this->c->get(Updater::class)->obstacle(),
        ]);
    }

    public function check(): Response
    {
        try {
            $this->c->get(Releases::class)->check();
        } catch (RuntimeException $e) {
            $this->c->get(Log::class)->error('updates', $e);

            return $this->to('admin.updates', flash: $this->phrase('update.nocheck'), tone: 'danger');
        }

        return $this->to('admin.updates', flash: $this->phrase($this->c->get(Releases::class)->newer() === null ? 'update.current' : 'update.found'));
    }

    public function apply(Request $request): Response
    {
        $release = $this->c->get(Releases::class)->newer();
        // The version that was on the page, and not one that came out since.
        if ($release === null || $request->post('version') !== $release->version) {
            return $this->to('admin.updates', flash: $this->phrase('update.changed'), tone: 'danger');
        }
        @set_time_limit(300);
        ignore_user_abort(true);
        // All that is needed after the files have changed is made before: a class loaded then would be the new version's.
        $done = $this->to('admin.updates', flash: $this->phrase('update.done', ['version' => $release->version]));
        class_exists(UpdateException::class);
        $this->audit($request, 'panel.update', 'panel', $release->version, ['before' => SP_VERSION, 'after' => $release->version]);
        try {
            $this->c->get(Updater::class)->apply($release);
        } catch (UpdateException $e) {
            $this->c->get(Log::class)->error('update', $e);

            return $this->to('admin.updates', flash: $this->phrase($e->getMessage(), $e->values), tone: 'danger');
        }

        return $done;
    }
}
