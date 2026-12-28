<?php

declare(strict_types=1);

namespace App\Core\View;

use App\Core\Auth\Authenticator;
use App\Core\Http\Router;
use App\Core\Module\{Figure, Hooks, ModuleManager, NavEntry, Panel};
use App\Core\Support\Log;
use Throwable;

defined('SP_ROOT') || exit;

/** The menus and arrangeable panels around a page, filtered by permission and put in the saved order. */
final readonly class Chrome
{
    public function __construct(
        private Hooks $hooks,
        private ModuleManager $modules,
        private Layout $layout,
        private Router $router,
        private Authenticator $auth,
        private Engine $views,
        private Log $log,
    ) {
    }

    /** @return list<NavEntry> without Admin, which always comes last and only staff see */
    public function menu(): array
    {
        $names = $this->layout->get()['names'];
        $entries = $this->allowed($this->layout->shown('nav', $this->entries('public')));

        return array_map(static fn (NavEntry $n): NavEntry => isset($names[$n->id]) ? $n->renamed($names[$n->id]) : $n, $entries);
    }

    /**
     * Every public entry whoever may see it, for the layout editor.
     *
     * @return list<NavEntry>
     */
    public function entries(string $area): array
    {
        $entries = $area === 'public' ? [new NavEntry('home', 'nav.home', $this->router->url('home'), 'house-door-fill', 0)] : [];
        foreach ($this->modules->runningManifests() as $id => $manifest) {
            foreach ($manifest->nav as $nav) {
                if ($nav['area'] === $area && $this->router->has($nav['route'])) {
                    $entries[] = new NavEntry(
                        $nav['route'],
                        $nav['label'],
                        $this->router->url($nav['route']),
                        $nav['icon'],
                        $nav['weight'],
                        $nav['permission'],
                    );
                }
            }
        }
        foreach ($this->hooks->collect("nav.$area") as $entry) {
            if ($entry instanceof NavEntry) {
                $entries[] = $entry;
            }
        }
        usort($entries, static fn (NavEntry $a, NavEntry $b): int => $a->weight <=> $b->weight);

        return $entries;
    }

    /** @return list<NavEntry> */
    public function footer(): array
    {
        return $this->allowed($this->layout->shown('footer', $this->entries('footer')));
    }

    /** @return list<NavEntry> */
    public function adminMenu(): array
    {
        $core = [
            new NavEntry('admin', 'admin.dashboard', $this->router->url('admin'), 'speedometer2'),
            new NavEntry('admin.modules', 'admin.modules', $this->router->url('admin.modules'), 'puzzle-fill', permission: 'panel.modules'),
            new NavEntry('admin.roles', 'admin.roles', $this->router->url('admin.roles'), 'person-badge', permission: 'panel.roles'),
            new NavEntry('admin.users', 'admin.users', $this->router->url('admin.users'), 'people-fill', permission: 'panel.users'),
            new NavEntry('admin.theme', 'admin.theme', $this->router->url('admin.theme'), 'palette-fill', permission: 'panel.theme'),
            new NavEntry('admin.layout', 'admin.layout', $this->router->url('admin.layout'), 'layout-sidebar-inset', permission: 'panel.layout'),
            new NavEntry('admin.content', 'admin.content', $this->router->url('admin.content'), 'pencil-square', permission: 'panel.content'),
            new NavEntry('admin.settings', 'admin.settings', $this->router->url('admin.settings'), 'gear-fill', permission: 'panel.settings'),
            new NavEntry('admin.updates', 'admin.updates', $this->router->url('admin.updates'), 'cloud-arrow-down-fill', permission: 'panel.update'),
            new NavEntry('admin.audit', 'admin.audit', $this->router->url('admin.audit'), 'journal-text', permission: 'panel.audit'),
        ];

        return $this->allowed($core);
    }

    /** @return list<NavEntry> */
    public function adminModuleMenu(): array
    {
        return $this->allowed($this->entries('admin'));
    }

    /**
     * The panels of a group for this visitor, in the saved order, each with its column span.
     *
     * @return list<array{Panel, int}>
     */
    public function panels(string $group, mixed ...$args): array
    {
        $panels = $this->allowed($this->layout->shown($group, $this->allPanels($group, ...$args)));

        $spans = Layout::spans(array_column($panels, 'size'));

        return array_map(static fn (Panel $p, int $i): array => [$p, $spans[$i]], $panels, array_keys($panels));
    }

    /**
     * The figures of a group, in the saved order. One whose database does not answer is left out: a zero would be a claim.
     *
     * @return list<array{Figure, int, ?int}> with its value, and what that is out of
     */
    public function figures(string $group): array
    {
        $figures = [];
        foreach ($this->layout->shown($group, $this->allFigures($group)) as $figure) {
            try {
                $value = ($figure->value)();
                if ($value !== null) {
                    $figures[] = is_array($value) ? [$figure, ...$value] : [$figure, $value, null];
                }
            } catch (Throwable $e) {
                $this->log->error("figure $figure->id", $e);
            }
        }

        return $figures;
    }

    /** @return list<Figure> */
    public function allFigures(string $group): array
    {
        return array_values(array_filter($this->hooks->collect($group), static fn (mixed $f): bool => $f instanceof Figure));
    }

    /** A panel that fails says so in its own place; the rest of the page goes on without it. */
    public function render(Panel $panel): Raw
    {
        try {
            return ($panel->render)();
        } catch (Throwable $e) {
            $this->log->error("panel $panel->id", $e);

            return $this->views->partial('partials/unavailable', ['label' => $panel->label]);
        }
    }

    /** The first tab of a player's page, made of the profile.overview panels; null when no module adds one. */
    public function overview(string $steamId): ?Panel
    {
        $panels = $this->panels('profile.overview', $steamId);

        return $panels === [] ? null : new Panel(
            'overview',
            'player.overview',
            fn (): Raw => $this->views->partial('partials/panels', ['panels' => $panels]),
        );
    }

    /** @return list<string> modules/<id>/public/<id>.css of each running module: its panels show on pages that are not its own */
    public function styles(): array
    {
        $styles = [];
        foreach ($this->modules->runningManifests() as $id => $manifest) {
            if (is_file("$manifest->path/public/$id.css")) {
                $styles[] = "modules/$id/public/$id.css";
            }
        }

        return $styles;
    }

    /** @return list<Panel> */
    public function allPanels(string $group, mixed ...$args): array
    {
        return array_values(array_filter($this->hooks->collect($group, ...$args), static fn (mixed $p): bool => $p instanceof Panel));
    }

    /**
     * @template T of NavEntry|Panel
     * @param list<T> $items
     * @return list<T>
     */
    private function allowed(array $items): array
    {
        $user = $this->auth->user();

        return array_values(array_filter($items, static fn (NavEntry|Panel $i): bool => $i->permission === null || $user->can($i->permission)));
    }
}
