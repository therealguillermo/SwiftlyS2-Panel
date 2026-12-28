<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\{Config, Settings};
use App\Core\Http\{Request, Response};
use App\Core\I18n\Translator;
use App\Core\Schedule\Scheduler;
use App\Core\Steam\SteamProfiles;
use DateTimeZone;

defined('SP_ROOT') || exit;

final class SettingsController extends Controller
{
    public function show(): Response
    {
        $settings = $this->c->get(Settings::class);
        $key = $settings->string('core', 'cron_key');
        if ($key === '') {
            $settings->set('core', 'cron_key', $key = bin2hex(random_bytes(24)));
        }

        return $this->view('admin/settings', [
            'name' => $settings->string('core', 'community'),
            'timeZone' => $settings->string('core', 'time_zone', 'UTC'),
            'timeZones' => DateTimeZone::listIdentifiers(),
            'defaultLocale' => $settings->string('core', 'locale', 'en'),
            'locales' => $this->c->get(Translator::class)->available(),
            'hasSteamKey' => $this->c->get(SteamProfiles::class)->hasKey(),
            'tasks' => $this->c->get(Scheduler::class)->overview(),
            'isExternal' => $this->c->get(Scheduler::class)->isExternal(),
            'cronUrl' => rtrim($this->c->get(Config::class)->string('app.url'), '/') . "/cron.php?key=$key",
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
        // Never shown again, and not written to the audit log.
        $steamKey = strtoupper(trim($request->post('steam_key')));
        $isRemoved = $request->post('steam_key_remove') === '1';
        if (!$isRemoved && $steamKey !== '' && (!preg_match('/^[0-9A-F]{32}$/D', $steamKey) || $this->c->get(SteamProfiles::class)->refuses($steamKey))) {
            return $this->to('admin.settings', flash: $this->phrase('settings.steam.refused'), tone: 'danger');
        }
        $settings = $this->c->get(Settings::class);
        $before = array_intersect_key($settings->all('core'), $new);
        foreach ($new as $key => $value) {
            $settings->set('core', $key, $value);
        }
        if ($isRemoved) {
            $settings->set('steam', 'api_key', '');
            $new['steam_key'] = 'removed';
        } elseif ($steamKey !== '') {
            $settings->set('steam', 'api_key', $steamKey);
            $new['steam_key'] = 'changed';
        }
        $this->audit($request, 'panel.settings.update', 'settings', 'core', ['before' => $before, 'after' => $new]);

        return $this->to('admin.settings', flash: 'Settings saved.');
    }
}
