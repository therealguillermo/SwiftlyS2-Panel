<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\{Controller, HomeController, PlayerController};
use App\Core\Http\{Request, Response};
use App\Core\Module\Hooks;
use App\Core\View\{Chrome, Layout};

defined('SP_ROOT') || exit;

final class LayoutController extends Controller
{
    private const array GROUPS = [
        HomeController::GROUP => 'layout.group.landing',
        PlayerController::TABS => 'layout.group.tabs',
        PlayerController::OVERVIEW => 'layout.group.overview',
    ];

    /** Panels are only listed here and never rendered, so which player they are for does not matter. */
    private const string ANYONE = '76561197960265729';

    public function show(): Response
    {
        HomeController::addHero($this->c);
        $layout = $this->c->get(Layout::class);
        $chrome = $this->c->get(Chrome::class);
        $this->c->get(Hooks::class)->on(PlayerController::TABS, static fn (string $id) => $chrome->overview($id), 0);
        $groups = [];
        foreach (self::GROUPS as $group => $label) {
            $panels = $layout->arrange($group, $chrome->allPanels($group, ...($group === HomeController::GROUP ? [] : [self::ANYONE])));
            if ($panels !== []) {
                $groups[$group] = ['label' => $label, 'panels' => $panels];
            }
        }

        $others = [
            HomeController::FIGURES => ['layout.group.figures', $chrome->allFigures(HomeController::FIGURES)],
            DashboardController::FIGURES => ['layout.group.dashboard', $chrome->allFigures(DashboardController::FIGURES)],
            'footer' => ['layout.group.footer', $chrome->entries('footer')],
        ];
        foreach ($others as $group => [$label, $items]) {
            if ($items !== []) {
                $groups[$group] = ['label' => $label, 'panels' => $layout->arrange($group, $items)];
            }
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
        // Groups this page did not show stay as they are, such as those of a module that is off.
        $order = $request->postArray('order');
        $layout->save($request->post('reset') === '1' ? [] : [
            'nav' => $request->post('nav'),
            'width' => $request->post('width'),
            'order' => $order + $before['order'],
            'hidden' => $request->postArray('hidden') + array_diff_key($before['hidden'], $order), // an unticked box is not sent
            'names' => $request->postArray('names') + $before['names'],
        ]);
        $this->audit($request, 'panel.layout.update', 'layout', 'site', ['before' => $before, 'after' => $layout->get()]);

        return $this->to('admin.layout', flash: 'Layout saved. Every visitor gets it now.');
    }
}
