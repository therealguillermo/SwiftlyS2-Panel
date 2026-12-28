<?php

declare(strict_types=1);

namespace Modules\Shop;

use App\Controllers\{Controller, PlayerController};
use App\Core\Http\{HttpException, Request, Response};
use App\Core\I18n\Phrase;
use App\Core\Module\{Figure, Hooks};
use App\Core\Site\{UploadException, Uploads};
use App\Core\Support\{Cache, Money, SteamId};
use InvalidArgumentException;

defined('SP_ROOT') || exit;

final class StaffController extends Controller
{
    public function ledger(Request $request): Response
    {
        $this->require('shop.ledger.view');
        $action = $request->query('action');
        $page = max(1, min(10_000, (int) $request->query('page')));
        $ledger = $this->c->get(Ledger::class);

        $query = mb_substr(trim($request->query('q')), 0, 64);
        $isWebOnly = $request->query('web') === '1';
        $day = $this->c->get(Cache::class)->remember('shop.day', 60, static fn (): array => $ledger->figures(time() - 86_400));
        $figure = static fn (string $key, string $icon, string $tone): array => [
            new Figure("shop.$key", "shop.day.$key", static fn (): int => 0, $icon, $tone),
            in_array($key, ['spent', 'given'], true) ? intdiv($day[$key], 100) : $day[$key],
            null,
        ];

        return $this->view('shop::ledger', $ledger->page($action, $page, $query, $isWebOnly) + [
            'action' => $action,
            'page' => $page,
            'filter' => array_filter(['q' => $query, 'web' => $isWebOnly ? '1' : '']),
            'figures' => $ledger->isKept() ? [
                $figure('purchases', 'cart-fill', 'accent'),
                $figure('spent', 'coin', 'danger'),
                $figure('given', 'coin', 'gold'),
                $figure('web', 'globe2', 'info'),
            ] : [],
            'isKept' => $ledger->isKept(),
        ]);
    }

    public function adjust(Request $request): Response
    {
        $this->require('shop.credits.manage');
        $steamId = $this->player($request);
        $credits = ShopController::whole($request->post('credits'));
        if ($credits === null) {
            return $this->back($steamId, 'shop.no.amount', 'danger');
        }
        $isGiving = $request->post('do') !== 'remove';
        try {
            if ($isGiving) {
                $this->shop()->giveCredits($steamId, $this->name($steamId), $credits);
                $moved = $credits * 100;
            } else {
                $moved = $this->shop()->removeCredits($steamId, $this->name($steamId), $credits);
            }
        } catch (Refused $no) {
            return $this->refuse($no, $steamId);
        }
        $this->audit($request, $isGiving ? 'shop.credits.give' : 'shop.credits.remove', 'player', $steamId, ['credits' => Money::sql($moved)]);

        return $this->back($steamId, new Phrase($isGiving ? 'shop.staff.given' : 'shop.staff.taken', ['credits' => Money::format($moved)]));
    }

    public function item(Request $request): Response
    {
        $this->require('shop.items.manage');
        $steamId = $this->player($request);
        $id = Catalog::id($request->post('id'));
        $isGrant = $request->post('do') !== 'revoke';
        try {
            $had = $isGrant ? $this->shop()->grant($steamId, $id) : $this->shop()->revoke($steamId, $id);
        } catch (Refused $no) {
            return $this->refuse($no, $steamId);
        }
        $this->audit(
            $request,
            $isGrant ? 'shop.item.grant' : 'shop.item.revoke',
            'player',
            $steamId,
            ['item' => $id] + ($isGrant ? [] : ['before' => $had]),
        );

        return $this->back($steamId, $isGrant ? 'shop.staff.granted' : 'shop.staff.revoked');
    }

    public function catalog(string $module = '', string $config = '', ?Phrase $error = null): Response
    {
        $this->require('shop.catalog');
        $catalog = $this->c->get(Catalog::class);

        return $this->view('shop::catalog', [
            'sources' => $catalog->sources(),
            'items' => $catalog->items(),
            'look' => $this->c->get(Look::class),
            'problems' => $catalog->problems(),
            'module' => $module,
            'config' => $config,
            'error' => $error,
        ], $error === null ? 200 : 422);
    }

    public function saveCatalog(Request $request): Response
    {
        $this->require('shop.catalog');
        $catalog = $this->c->get(Catalog::class);
        $module = trim($request->post('module'));
        $before = count($catalog->items());
        try {
            match ($request->post('do')) {
                'web' => $catalog->sellOnWeb($module, $request->post('web') === '1'),
                'remove' => $catalog->remove($module),
                default => $catalog->import($module, $request->post('config')),
            };
        } catch (InvalidArgumentException $e) {
            return $this->catalog($module, $request->post('config'), Phrase::of($e));
        }
        $this->audit(
            $request,
            'shop.catalog',
            'module',
            $module,
            ['do' => $request->post('do') ?: 'import', 'before' => $before, 'items' => count($catalog->items())],
        );

        return $this->to('shop.catalog', flash: new Phrase('shop.import.saved', ['count' => count($catalog->items())]));
    }

    public function saveLook(Request $request): Response
    {
        $look = $this->c->get(Look::class);
        $known = array_flip(array_column($this->c->get(Catalog::class)->items(), 'category'));
        $before = $after = [];
        foreach (array_intersect_key($request->postArray('look'), $known) as $name => $sent) {
            $icon = is_array($sent) && is_string($sent['icon'] ?? null) ? trim($sent['icon']) : '';
            $tone = is_array($sent) && is_string($sent['tone'] ?? null) ? $sent['tone'] : '';
            if (!Look::isIcon($icon) || !in_array($tone, Look::TONES, true)) {
                return $this->to('shop.catalog', flash: new Phrase('shop.look.noicon', ['name' => (string) $name]), tone: 'danger');
            }
            $before[(string) $name] = $look->category((string) $name);
            $after[(string) $name] = ['icon' => $icon, 'tone' => $tone];
        }
        $look->saveCategories($after);
        $this->audit($request, 'shop.look', 'shop', 'categories', ['before' => $before, 'after' => $after]);

        return $this->to('shop.catalog', flash: 'shop.look.saved');
    }

    public function picture(Request $request): Response
    {
        $id = Catalog::id($request->post('id'));
        $look = $this->c->get(Look::class);
        $uploads = $this->c->get(Uploads::class);
        $pictures = $look->pictures();
        $old = $pictures[$id] ?? '';
        $isDelete = $request->post('do') === 'delete';
        $file = $request->file('picture');
        if (!$isDelete && ($file === null || $this->c->get(Catalog::class)->item($id) === null)) {
            return $this->to('shop.catalog', flash: 'shop.picture.choose', tone: 'danger');
        }
        try {
            $new = $isDelete || $file === null ? '' : $uploads->store($file, 'shop', 640);
        } catch (UploadException $e) {
            return $this->to('shop.catalog', flash: Phrase::of($e), tone: 'danger');
        }
        $look->savePictures(array_filter([$id => $new] + $pictures, static fn (string $p): bool => $p !== ''));
        $uploads->remove($old);
        $this->audit($request, $isDelete ? 'shop.picture.delete' : 'shop.picture.update', 'item', $id, ['before' => $old, 'after' => $new]);

        return $this->to('shop.catalog', flash: $isDelete ? 'shop.picture.removed' : 'shop.picture.saved');
    }

    private function player(Request $request): string
    {
        return SteamId::parse($request->post('steamid')) ?? throw HttpException::notFound('error.notsteam');
    }

    private function name(string $steamId): string
    {
        return PlayerController::names($this->c->get(Hooks::class), [$steamId])[$steamId] ?? $steamId;
    }

    private function refuse(Refused $no, string $steamId): Response
    {
        return $this->back($steamId, new Phrase("shop.no.$no->reason", $no->values), 'danger');
    }

    private function back(string $steamId, string|Phrase $flash, string $tone = 'success'): Response
    {
        return $this->to('player', ['steamid' => $steamId], $flash, $tone, ['tab' => 'shop']);
    }

    private function require(string $permission): void
    {
        $this->user()->can($permission) || throw HttpException::forbidden($permission);
    }

    private function shop(): Shop
    {
        return $this->c->get(Shop::class);
    }
}
