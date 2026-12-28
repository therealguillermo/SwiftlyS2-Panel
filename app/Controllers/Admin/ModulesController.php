<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Db\ConnectionManager;
use App\Core\Http\{HttpException, Request, Response};
use App\Core\I18n\Phrase;
use App\Core\Module\{Health, Manifest, ModuleManager, ModuleSettings};
use App\Core\Settings;

defined('SP_ROOT') || exit;

final class ModulesController extends Controller
{
    public function show(): Response
    {
        return $this->view('admin/modules', ['modules' => self::overview($this->manager()), 'invalid' => $this->manager()->invalid()]);
    }

    /** @return list<array{manifest: Manifest, enabled: bool, health: Health, settings: ModuleSettings}> */
    public static function overview(ModuleManager $manager): array
    {
        return array_values(array_map(static fn (Manifest $m): array => [
            'manifest' => $m,
            'enabled' => in_array($m->id, $manager->enabledIds(), true),
            'health' => $manager->health($m->id),
            'settings' => $manager->settings($m->id),
        ], $manager->all()));
    }

    public function toggle(Request $request, string $id): Response
    {
        $manifest = $this->manifest($id);
        $name = new Phrase($manifest->name);
        $on = $request->post('enabled') === '1';
        $refused = $on ? $this->manager()->enable($id) : $this->manager()->disable($id);
        if ($refused !== null) {
            return $this->to('admin.modules', flash: new Phrase('modules.refused', ['name' => $name, 'why' => $refused]), tone: 'danger');
        }
        $this->audit($request, $on ? 'panel.module.enable' : 'panel.module.disable', 'module', $id, ['version' => $manifest->version]);

        return $this->to('admin.modules', flash: new Phrase($on ? 'modules.enabled' : 'modules.disabled', ['name' => $name]));
    }

    /** @param array<string, Phrase> $errors */
    public function settings(string $id, array $errors = []): Response
    {
        $manifest = $this->manifest($id);
        $settings = $this->manager()->settings($id);

        return $this->view('admin/module-settings', [
            'manifest' => $manifest,
            'settings' => $settings,
            'errors' => $errors,
            'connections' => $this->c->get(ConnectionManager::class)->names(),
        ], $errors === [] ? 200 : 422);
    }

    public function saveSettings(Request $request, string $id): Response
    {
        $manifest = $this->manifest($id);
        $settings = $this->manager()->settings($id);
        $sent = array_intersect_key($request->postArray('s'), $manifest->settings);
        foreach ($manifest->settings as $key => $spec) {
            if ($spec['type'] === 'bool') {
                $sent[$key] = isset($sent[$key]); // an unticked box is not sent
            }
        }
        $before = array_map($settings->get(...), array_combine(array_keys($manifest->settings), array_keys($manifest->settings)));
        /** @var array<string, mixed> $sent */
        $errors = $settings->save($sent);
        if ($errors !== []) {
            return $this->settings($id, $errors);
        }
        $names = $this->c->get(ConnectionManager::class)->names();
        foreach ($request->postArray('c') as $key => $name) {
            if (isset($manifest->connections[$key]) && in_array($name, $names, true)) {
                $this->c->get(Settings::class)->set($id, "connection.$key", $name);
            }
        }
        $this->audit($request, 'panel.module.settings', 'module', $id, ['before' => $before, 'after' => $sent]);

        return $this->to('admin.modules', flash: new Phrase('modules.saved', ['name' => new Phrase($manifest->name)]));
    }

    private function manifest(string $id): Manifest
    {
        return $this->manager()->all()[$id] ?? throw HttpException::notFound('modules.gone');
    }

    private function manager(): ModuleManager
    {
        return $this->c->get(ModuleManager::class);
    }
}
