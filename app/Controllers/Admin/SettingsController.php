<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Http\{Request, Response};
use App\Core\I18n\Translator;
use App\Core\Settings;
use DateTimeZone;

defined('SP_ROOT') || exit;

final class SettingsController extends Controller
{
    public function show(): Response
    {
        $settings = $this->c->get(Settings::class);

        return $this->view('admin/settings', [
            'name' => $settings->string('core', 'community'),
            'timeZone' => $settings->string('core', 'time_zone', 'UTC'),
            'timeZones' => DateTimeZone::listIdentifiers(),
            'defaultLocale' => $settings->string('core', 'locale', 'en'),
            'locales' => $this->c->get(Translator::class)->available(),
        ]);
    }

    public function save(Request $request): Response
    {
        $new = ['community' => trim($request->post('community')), 'time_zone' => $request->post('time_zone'), 'locale' => $request->post('locale')];
        $wrong = match (true) {
            $new['community'] === '' || mb_strlen($new['community']) > 48 => 'Give the community a name of at most 48 characters.',
            !in_array($new['time_zone'], DateTimeZone::listIdentifiers(), true) => 'There is no such time zone.',
            !isset($this->c->get(Translator::class)->available()[$new['locale']]) => 'There is no such language.',
            default => null,
        };
        if ($wrong !== null) {
            return $this->to('admin.settings', flash: $wrong, tone: 'danger');
        }
        $settings = $this->c->get(Settings::class);
        $before = array_intersect_key($settings->all('core'), $new);
        foreach ($new as $key => $value) {
            $settings->set('core', $key, $value);
        }
        $this->audit($request, 'panel.settings.update', 'settings', 'core', ['before' => $before, 'after' => $new]);

        return $this->to('admin.settings', flash: 'Settings saved.');
    }
}
