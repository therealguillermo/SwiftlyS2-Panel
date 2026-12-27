<?php

declare(strict_types=1);

namespace Modules\Servers;

use App\Controllers\Controller;
use App\Core\Http\{HttpException, Response};

defined('SP_ROOT') || exit;

final class ServersController extends Controller
{
    public function index(): Response
    {
        return $this->view('servers::index', ['servers' => $this->c->get(ServerList::class)->all()]);
    }

    public function show(string $guid): Response
    {
        $server = $this->c->get(ServerList::class)->find($guid) ?? throw HttpException::notFound('There is no such server.');

        return $this->view('servers::show', ['server' => $server, 'staff' => $this->user()->can('admins.sessions.view')]);
    }
}
