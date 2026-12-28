<?php

declare(strict_types=1);

namespace Modules\WeaponSkins;

use App\Controllers\Controller;
use App\Core\Access\GamePermissions;
use App\Core\Http\{HttpException, Request, Response};
use App\Core\I18n\Translator;
use App\Core\Module\Hooks;
use InvalidArgumentException;

defined('SP_ROOT') || exit;

/** The skin changer (POC §8.3). Players change only their own loadout, and only what ItemPermissions gives them. */
final class SkinsController extends Controller
{
    /** section => [icon, key of ItemPermissions] */
    private const array SECTIONS = [
        'weapons' => ['crosshair', 'WeaponSkins'],
        'knives' => ['scissors', 'KnifeSkins'],
        'gloves' => ['hand-index-thumb', 'GloveSkins'],
        'agents' => ['person-bounding-box', 'Agents'],
        'music' => ['music-note-beamed', 'MusicKits'],
        'graffiti' => ['brush-fill', 'Graffiti'],
        'pins' => ['pin-angle-fill', 'Pins'],
    ];
    private const int FOUND = 60;

    /** @var array{list<string>, bool}|null */
    private ?array $held = null;

    public function section(Request $request, string $section): Response
    {
        if (!$this->catalog()->isReady()) {
            return $this->view('weaponskins::empty');
        }
        $team = $this->team($request->query('team'), $section);
        if (!$this->may(self::SECTIONS[$section][1])) {
            return $this->locked($section, $team);
        }

        return match ($section) {
            'weapons', 'knives', 'gloves' => $this->items($request, $section, $team),
            default => $this->picks($section, $team),
        };
    }

    /** @param 'weapons'|'knives'|'gloves' $section */
    private function items(Request $request, string $section, string $team): Response
    {
        $first = $this->teams($team)[0];
        $items = $this->catalog()->items($section);
        $counts = [];
        if ($section === 'weapons') {
            $found = array_count_values(array_column($items, 'category'));
            $counts = array_filter(array_replace(array_fill_keys(array_keys(Catalog::CATEGORIES), 0), $found));
        }
        $category = isset($counts[$request->query('category')]) ? $request->query('category') : (string) array_key_first($counts);
        if ($counts !== []) {
            $items = array_filter($items, static fn (array $item): bool => ($item['category'] ?? '') === $category);
        }

        $skins = $this->loadout()->skins($this->steamId(), $first);
        $worn = $this->worn($section, $first);
        $tiles = [];
        foreach ($items as $def => $item) {
            $finishes = $this->catalog()->finishes($def);
            $isWorn = $section === 'weapons' ? isset($skins[$def]) : $def === $worn;
            $finish = $isWorn ? $finishes[($skins[$def] ?? null)->paint ?? 0] ?? null : null;
            // Most gloves have no picture of their own, so theirs is the rarest finish.
            $ownImage = $item['image'] !== '' ? $item['image'] : reset($finishes)['image'] ?? '';
            $tiles[$def] = [
                'item' => $item,
                'image' => $finish['image'] ?? $ownImage,
                'finish' => $finish,
                'isWorn' => $isWorn,
            ];
        }

        return $this->page('weaponskins::items', $section, $team, ['items' => $tiles, 'counts' => $counts, 'category' => $category]);
    }

    private function picks(string $section, string $team): Response
    {
        $id = $this->steamId();
        $loadout = $this->loadout();
        $isAgents = $section === 'agents';
        $graffiti = $section === 'graffiti' ? $loadout->graffiti($id) : null;
        $list = $this->catalog()->all($section);

        return $this->page('weaponskins::picks', $section, $team, [
            'list' => $isAgents ? array_filter($list, static fn (array $agent): bool => ($agent['team'] ?? 0) === (int) $team) : $list,
            'chosen' => match ($section) {
                'agents' => $loadout->agent($id, (int) $team),
                'music' => $loadout->music($id),
                'pins' => $loadout->pin($id),
                default => $graffiti[0] ?? null,
            },
            'tint' => $graffiti[1] ?? 0,
            'patches' => $isAgents ? $loadout->patches($id, (int) $team) : [],
            'patchCatalog' => $isAgents ? $this->catalog()->all('patches') : [],
            'mayPatch' => $isAgents && $this->may('Patches'),
            'patchNeed' => $this->permissions()->needs['Patches'],
        ]);
    }

    /** The finishes of one weapon, knife or pair of gloves. */
    public function item(Request $request, int $def): Response
    {
        [$item, $section] = $this->itemOr404($def);
        $team = $this->team($request->query('team'), $section);
        if (!$this->may(self::SECTIONS[$section][1])) {
            return $this->locked($section, $team);
        }
        $first = $this->teams($team)[0];

        return $this->page('weaponskins::item', $section, $team, [
            'item' => $item,
            'finishes' => $this->catalog()->finishes($def),
            'skin' => $this->loadout()->skins($this->steamId(), $first)[$def] ?? null,
            'isWorn' => $section === 'weapons' || $this->worn($section, $first) === $def,
        ]);
    }

    public function inspect(Request $request, int $def, int $paint): Response
    {
        [$item, $section] = $this->itemOr404($def);
        $finish = $this->catalog()->finishes($def)[$paint] ?? throw HttpException::notFound('weaponskins.error.finish');
        $team = $this->team($request->query('team'), $section);
        if (!$this->may(self::SECTIONS[$section][1])) {
            return $this->locked($section, $team);
        }
        $saved = $this->loadout()->skins($this->steamId(), $this->teams($team)[0])[$def] ?? null;
        $may = [];
        foreach (['Wear', 'Seed', 'Nametag', 'StatTrak', 'Stickers', 'Keychains'] as $key) {
            $may[$key] = $this->may($key);
        }

        return $this->page('weaponskins::inspect', $section, $team, [
            'item' => $item,
            'finish' => $finish,
            // Another finish keeps wear, seed, tag and stickers, as in the plugin's menu.
            'skin' => $saved ?? new Skin($def, $paint, max($finish['min'], 0.000001)),
            'isSaved' => $saved !== null && $saved->paint === $paint,
            'stickers' => $section === 'weapons' ? $this->catalog()->all('stickers') : [],
            'charms' => $section === 'weapons' ? $this->catalog()->all('charms') : [],
            'may' => $may,
            'needs' => $this->permissions()->needs,
        ]);
    }

    public function save(Request $request, int $def, int $paint): Response
    {
        [$item, $section] = $this->itemOr404($def);
        $this->demand(self::SECTIONS[$section][1]);
        $teams = array_values(array_intersect(
            [Loadout::T, Loadout::CT],
            array_map(intval(...), array_filter($request->postArray('teams'), is_string(...))),
        ));
        $team = count($teams) === 2 ? 'both' : (string) ($teams[0] ?? Loadout::T);
        $back = fn (string $flash, string $tone): Response => $this->to(
            'weaponskins.inspect',
            ['def' => (string) $def, 'paint' => (string) $paint],
            $flash,
            $tone,
            ['team' => $team],
        );
        if ($teams === []) {
            return $back($this->text('weaponskins.error.team'), 'danger');
        }
        try {
            $ids = array_map(static fn (mixed $id): int => is_string($id) ? (int) $id : 0, $request->postArray('sticker'));
            $change = new SkinChange(
                $paint,
                $request->post('wear', '0'),
                $request->post('seed', '0'),
                $request->post('nametag'),
                $request->post('stattrak') === '1',
                $request->post('kills'),
                $request->post('kills_shown'),
                $ids,
                $request->post('charm') === '' ? null : (int) $request->post('charm'),
            );
            $before = $after = [];
            foreach ($teams as $t) {
                $before[$t] = $this->loadout()->skins($this->steamId(), $t)[$def] ?? null;
                $after[$t] = $change->on($before[$t] ?? new Skin($def), $this->may(...), $this->catalog());
            }
        } catch (InvalidArgumentException $e) {
            return $back($this->text($e->getMessage()), 'danger');
        }
        $this->loadout()->wear($this->steamId(), $after, $item['class'] ?? '', $change->kills !== null && $this->may('StatTrak'));
        $rows = static fn (array $skins): array => array_map(static fn (?Skin $s): ?array => $s?->row(), $skins);
        $this->log($request, $section, ['item' => $item['name'], 'before' => $rows($before), 'after' => $rows($after)]);

        return $back($this->saved(), 'success');
    }

    public function takeOff(Request $request, int $def): Response
    {
        [$item, $section] = $this->itemOr404($def);
        $this->demand(self::SECTIONS[$section][1]);
        $team = $this->team($request->post('team'), $section);
        $teams = $this->teams($team);
        $before = [];
        foreach ($teams as $t) {
            $before[$t] = ($this->loadout()->skins($this->steamId(), $t)[$def] ?? null)?->row();
        }
        $this->loadout()->takeOff($this->steamId(), $teams, $def, $item['class'] ?? '');
        $this->log($request, $section, ['item' => $item['name'], 'before' => $before, 'after' => null]);

        return $this->to('weaponskins.item', ['def' => (string) $def], $this->saved(), query: ['team' => $team]);
    }

    /** An agent, music kit, graffiti or pin. "0" takes it off. */
    public function pick(Request $request, string $section): Response
    {
        $this->demand(self::SECTIONS[$section][1]);
        $steamId = $this->steamId();
        $loadout = $this->loadout();
        $id = (int) $request->post('id');
        $picked = $id === 0 ? null : ($this->catalog()->all($section)[$id] ?? throw HttpException::notFound('weaponskins.error.item'));
        $team = $section === 'agents' ? $picked['team'] ?? (int) $this->team($request->post('team'), 'agents') : 0;
        $before = match ($section) {
            'agents' => $loadout->agent($steamId, $team),
            'music' => $loadout->music($steamId),
            'pins' => $loadout->pin($steamId),
            default => $loadout->graffiti($steamId),
        };
        $value = $picked['id'] ?? null;
        $tints = $picked['tints'] ?? [];
        $tint = isset($tints[(int) $request->post('tint')]) ? (int) $request->post('tint') : (int) array_key_first($tints);
        match ($section) {
            'agents' => $loadout->setAgent($steamId, $team, $value),
            'music' => $loadout->setMusic($steamId, $value),
            'pins' => $loadout->setPin($steamId, $value),
            default => $loadout->setGraffiti($steamId, $value, $tint),
        };
        $this->log(
            $request,
            $section,
            [
                'before' => $before,
                'after' => $section === 'graffiti' && $value !== null ? [$value, $tint] : $value,
            ] + ($team === 0 ? [] : ['team' => $team]),
        );

        return $this->to('weaponskins.section', ['section' => $section], $this->saved(), query: $team === 0 ? [] : ['team' => $team]);
    }

    public function patches(Request $request): Response
    {
        $this->demand('Agents');
        $this->demand('Patches');
        $team = (int) $this->team($request->post('team'), 'agents');
        $before = $this->loadout()->patches($this->steamId(), $team);
        $known = $this->catalog()->all('patches');
        $after = [];
        foreach (array_slice(array_values($request->postArray('patch')), 0, Loadout::PATCHES) as $slot => $id) {
            $id = is_string($id) ? (int) $id : 0;
            if ($id !== 0 && $id !== ($before[$slot] ?? 0) && !isset($known[$id])) {
                throw HttpException::notFound('weaponskins.error.patch');
            }
            $after[$slot] = $id;
        }
        $this->loadout()->setPatches($this->steamId(), $team, $after);
        $this->log($request, 'patches', ['team' => $team, 'before' => $before, 'after' => array_filter($after)]);

        return $this->to('weaponskins.section', ['section' => 'agents'], $this->saved(), query: ['team' => $team]);
    }

    /** Stickers, charms and patches for the picker, as there are far too many for the page. */
    public function find(Request $request, string $kind): Response
    {
        $found = $this->catalog()->search($kind, mb_substr($request->query('q'), 0, 64), self::FOUND);

        return Response::json(array_map(
            static fn (array $x): array => ['id' => $x['id'], 'name' => $x['name'], 'image' => $x['image'], 'rarity' => $x['rarity']],
            $found,
        ));
    }

    private function locked(string $section, string $team): Response
    {
        return $this->page('weaponskins::locked', $section, $team, ['need' => $this->permissions()->needs[self::SECTIONS[$section][1]]]);
    }

    /** @param array<string, mixed> $data */
    private function page(string $template, string $section, string $team, array $data): Response
    {
        $sections = [];
        foreach (self::SECTIONS as $id => [$icon, $key]) {
            $isItems = in_array($id, ['weapons', 'knives', 'gloves'], true);
            $sections[$id] = [
                'icon' => $icon,
                'need' => $this->may($key) ? null : $this->permissions()->needs[$key] ?? '',
                'count' => count($isItems ? $this->catalog()->items($id) : $this->catalog()->all($id)),
            ];
        }

        return $this->view($template, $data + ['team' => $team, 'section' => $section, 'locker' => [
            'section' => $section,
            'sections' => $sections,
            'team' => $team,
            'teams' => match ($section) {
                'music', 'graffiti', 'pins' => [],
                'agents' => ['2', '3'],
                default => ['2', '3', 'both'],
            },
            'here' => [
                isset($data['finish'], $data['item']) ? 'weaponskins.inspect' : (isset($data['item']) ? 'weaponskins.item' : 'weaponskins.section'),
                isset($data['item']) ? ['def' => $data['item']['id'], 'paint' => $data['finish']['paint'] ?? 0] : ['section' => $section],
                isset($data['category']) && $data['category'] !== '' ? ['category' => $data['category']] : [],
            ],
            'isIncomplete' => !$this->held()[1],
        ]]);
    }

    /** What the player wears of a kind that is worn one at a time. */
    private function worn(string $section, int $team): ?int
    {
        if ($section === 'gloves') {
            return $this->loadout()->gloves($this->steamId(), $team);
        }
        $class = $section === 'knives' ? $this->loadout()->knife($this->steamId(), $team) : null;
        foreach ($class === null ? [] : $this->catalog()->items('knives') as $def => $knife) {
            if (($knife['class'] ?? '') === $class) {
                return $def;
            }
        }

        return null;
    }

    /**
     * @return array{array{id: int, name: string, rarity: int, image: string, class?: string, category?: string}, 'weapons'|'knives'|'gloves'}
     */
    private function itemOr404(int $def): array
    {
        $item = $this->catalog()->item($def);
        $type = Catalog::type($def);

        return $item === null || $type === null ? throw HttpException::notFound('weaponskins.error.item') : [$item, $type];
    }

    /** Agents belong to one team, everything else can be set for both. */
    private function team(string $value, string $section): string
    {
        return $value === '3' || ($value === 'both' && $section !== 'agents') ? $value : '2';
    }

    /** @return non-empty-list<int> "both" shows what T has */
    private function teams(string $team): array
    {
        return $team === 'both' ? [Loadout::T, Loadout::CT] : [(int) $team];
    }

    /** What to do in game, which depends on whether the player is there now. */
    private function saved(): string
    {
        [$answers] = $this->c->get(Hooks::class)->ask('player.online', [$this->steamId()]);

        return $this->text(match (true) {
            in_array(true, $answers, true) => 'weaponskins.saved.online',
            $this->permissions()->syncsOnJoin === true => 'weaponskins.saved.join',
            default => 'weaponskins.saved',
        });
    }

    /** @param array<string, mixed> $details */
    private function log(Request $request, string $what, array $details): void
    {
        $this->audit($request, "weaponskins.$what.save", 'player', $this->steamId(), $details);
    }

    private function text(string $key): string
    {
        return $this->c->get(Translator::class)->get($key);
    }

    private function demand(string $key): void
    {
        if (!$this->user()->can('weaponskins.use')) {
            throw HttpException::forbidden('weaponskins.use');
        }
        if (!$this->may($key)) {
            throw HttpException::forbidden($this->permissions()->needs[$key] ?? "ItemPermissions.$key");
        }
    }

    private function may(string $key): bool
    {
        return $this->permissions()->allows($key, $this->held()[0]);
    }

    /** @return array{list<string>, bool} the player's in-game permissions, and whether every source answered */
    private function held(): array
    {
        return $this->held ??= $this->c->get(GamePermissions::class)->of($this->steamId(), $this->user()->roles);
    }

    private function steamId(): string
    {
        return $this->user()->steamId ?? throw HttpException::forbidden('weaponskins.use');
    }

    private function permissions(): ItemPermissions
    {
        return $this->c->get(ItemPermissions::class);
    }

    private function catalog(): Catalog
    {
        return $this->c->get(Catalog::class);
    }

    private function loadout(): Loadout
    {
        return $this->c->get(Loadout::class);
    }
}
