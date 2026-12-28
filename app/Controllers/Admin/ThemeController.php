<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Http\{Request, Response};
use App\Core\I18n\{Phrase, Refusal};
use App\Core\Theme\{Presets, Theme, Tokens};
use InvalidArgumentException;

defined('SP_ROOT') || exit;

final class ThemeController extends Controller
{
    public function show(): Response
    {
        $current = $this->c->get(Theme::class)->current();

        return $this->view('admin/theme', [
            'preset' => $current['preset'],
            'tokens' => $current['tokens'] + Tokens::defaults((string) file_get_contents(SP_ROOT . '/assets/css/panel.css')),
            'presets' => array_map(
                fn (array $p): array => ['label' => $this->phrase($p['label']), 'note' => $this->phrase($p['note'])] + $p,
                Presets::all(),
            ),
            'groups' => Tokens::editable(),
            'fonts' => Tokens::fonts(),
        ]);
    }

    public function save(Request $request): Response
    {
        $preset = $request->post('preset');
        try {
            if ($preset !== 'custom' && !isset(Presets::all()[$preset])) {
                throw new Refusal('theme.nopreset');
            }
            $tokens = $preset === 'custom' ? Tokens::clean((array) json_decode($request->post('tokens'), true)) : [];
        } catch (InvalidArgumentException $e) {
            return $this->to('admin.theme', flash: Phrase::of($e), tone: 'danger');
        }
        $theme = $this->c->get(Theme::class);
        $before = $theme->current();
        $theme->save($preset, $tokens);
        $this->audit($request, 'panel.theme.update', 'theme', $preset, ['before' => $before, 'after' => $theme->current()]);

        return $this->to('admin.theme', flash: 'theme.saved');
    }
}
