<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Container;
use App\Core\Http\{Response, Router};
use App\Core\Module\{Hooks, Panel};
use App\Core\Site\{Address, Site};
use App\Core\View\{Chrome, Engine};

defined('SP_ROOT') || exit;

/** The landing page: the hero, and whatever the enabled modules add. */
final class HomeController extends Controller
{
    public const string GROUP = 'landing.widgets';
    public const string FIGURES = 'landing.figures';

    public function show(): Response
    {
        self::addHero($this->c);

        return $this->view('pages/home', ['panels' => $this->c->get(Chrome::class)->panels(self::GROUP)]);
    }

    /** A panel like any other, so the layout editor can move it. */
    public static function addHero(Container $c): void
    {
        $c->get(Hooks::class)->on(self::GROUP, static fn (): Panel => new Panel('hero', 'landing.hero', static fn () => $c->get(Engine::class)->partial('partials/hero', [
            'figures' => $c->get(Chrome::class)->figures(self::FIGURES),
            'play' => self::secondButton($c->get(Site::class)->get('address'), $c->get(Router::class)),
        ]), Panel::WIDE), 0);
    }

    /** Without an address of the owner's it opens the server list, when a module has one. */
    private static function secondButton(string $address, Router $router): ?string
    {
        return $address !== '' ? Address::url($address, $router) : ($router->has('servers.index') ? $router->url('servers.index') : null);
    }
}
