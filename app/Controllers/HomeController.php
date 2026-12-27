<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Http\Response;
use App\Core\Module\{Hooks, Panel};
use App\Core\View\{Chrome, Engine};

defined('SP_ROOT') || exit;

/** The landing page: the hero, and whatever the enabled modules add. */
final class HomeController extends Controller
{
    public const string GROUP = 'landing.widgets';

    public function show(): Response
    {
        self::addHero($this->c->get(Hooks::class), $this->c->get(Engine::class));

        return $this->view('pages/home', ['panels' => $this->c->get(Chrome::class)->panels(self::GROUP)]);
    }

    /** A panel like any other, so the layout editor can move it. */
    public static function addHero(Hooks $hooks, Engine $views): void
    {
        $hooks->on(self::GROUP, static fn (): Panel => new Panel('hero', 'landing.hero', static fn () => $views->partial('partials/hero'), Panel::WIDE), 0);
    }
}
