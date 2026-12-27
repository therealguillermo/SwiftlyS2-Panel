<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\{Controller, HomeController};
use App\Core\Http\{Request, Response};
use App\Core\Module\Hooks;
use App\Core\View\{Chrome, Engine, Layout};

defined('SP_ROOT') || exit;

final class LayoutController extends Controller
{
    /** The groups whose panels do not depend on a player. Profile groups join them with the player page. */
    private const array GROUPS = [HomeController::GROUP => 'layout.group.landing'];

    public function show(): Response
    {
        HomeController::addHero($this->c->get(Hooks::class), $this->c->get(Engine::class));
        $layout = $this->c->get(Layout::class);
        $chrome = $this->c->get(Chrome::class);
        $groups = [];
        foreach (self::GROUPS as $group => $label) {
            $groups[$group] = ['label' => $label, 'panels' => $layout->arrange($group, $chrome->allPanels($group))];
        }

        return $this->view('admin/layout', [
            'current' => $layout->get(),
            'menu' => $layout->arrange('nav', $chrome->entries('public')),
            'groups' => $groups,
        ]);
    }

    public function save(Request $request): Response
    {
        $layout = $this->c->get(Layout::class);
        $before = $layout->get();
        // Groups this page did not show keep their order, such as those of a module that is off.
        $order = $request->post('reset') === '1' ? [] : $request->postArray('order') + $before['order'];
        $layout->save($request->post('reset') === '1' ? [] : ['nav' => $request->post('nav'), 'width' => $request->post('width'), 'order' => $order]);
        $this->audit($request, 'panel.layout.update', 'layout', 'site', ['before' => $before, 'after' => $layout->get()]);

        return $this->to('admin.layout', flash: 'Layout saved. Every visitor gets it now.');
    }
}
