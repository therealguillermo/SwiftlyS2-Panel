<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\{Audit, Settings};
use App\Core\Http\{Request, Response};
use DateTimeZone;

defined('SP_ROOT') || exit;

final class AuditController extends Controller
{
    private const int PER_PAGE = 50;

    public function show(Request $request): Response
    {
        $audit = $this->c->get(Audit::class);
        $pages = max(1, (int) ceil($audit->count() / self::PER_PAGE));
        $page = min($pages, max(1, (int) $request->query('page', '1')));

        return $this->view('admin/audit', [
            'rows' => $audit->latest(self::PER_PAGE, ($page - 1) * self::PER_PAGE),
            'page' => $page,
            'pages' => $pages,
            'zone' => new DateTimeZone($this->c->get(Settings::class)->string('core', 'time_zone', 'UTC')),
        ]);
    }
}
