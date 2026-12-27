<?php

declare(strict_types=1);

namespace Modules\Admins;

use App\Controllers\Controller;
use App\Core\Http\Response;

defined('SP_ROOT') || exit;

/** Admin -> Admins & groups. Read only until staff actions arrive. */
final class AdminsController extends Controller
{
    public function admins(): Response
    {
        return $this->page('list');
    }

    public function groups(): Response
    {
        return $this->page('groups');
    }

    public function exclusions(): Response
    {
        return $this->page('exclusions');
    }

    private function page(string $tab): Response
    {
        return $this->view("admins::admin-$tab", ['access' => $this->c->get(AdminAccess::class), 'servers' => $this->c->get(Punishments::class)->servers()]);
    }
}
