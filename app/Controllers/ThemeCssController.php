<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Http\{Request, Response};
use App\Core\Theme\Theme;

defined('SP_ROOT') || exit;

final class ThemeCssController extends Controller
{
    public function show(Request $request): Response
    {
        $theme = $this->c->get(Theme::class);
        // Only the address that names this very content may be kept; any other gets the current theme for now.
        $current = hash_equals($theme->hash(), $request->query('v'));

        return new Response($theme->css(), 200, [
            'Content-Type' => 'text/css; charset=utf-8',
            'Cache-Control' => $current ? 'public, max-age=31536000, immutable' : 'no-cache',
        ]);
    }
}
