<?php

declare(strict_types=1);

namespace Modules\Shop;

use App\Controllers\{Controller, PlayerController};
use App\Core\Http\{HttpException, Request, Response};
use App\Core\I18n\Translator;
use App\Core\Module\Hooks;
use App\Core\Support\{Money, SteamId};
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

        return $this->view('shop::ledger', $ledger->page($action, $page) + ['action' => $action, 'page' => $page, 'isKept' => $ledger->isKept()]);
    }

    public function adjust(Request $request): Response
    {
        $this->require('shop.credits.manage');
        $steamId = $this->player($request);
        $credits = ShopController::whole($request->post('credits'));
        if ($credits === null) {
            return $this->back($steamId, 'Write a whole number of credits above zero.', 'danger');
        }
        $isGiving = $request->post('do') !== 'remove';
        try {
            $moved = $credits * 100;
            $isGiving ? $this->shop()->giveCredits($steamId, $this->name($steamId), $credits) : $moved = $this->shop()->removeCredits($steamId, $this->name($steamId), $credits);
        } catch (Refused $no) {
            return $this->refuse($no, $steamId);
        }
        $this->audit($request, $isGiving ? 'shop.credits.give' : 'shop.credits.remove', 'player', $steamId, ['credits' => Money::sql($moved)]);

        return $this->back($steamId, Money::format($moved) . ($isGiving ? ' credits given; if they are playing, they see them after they rejoin.' : ' credits removed.'));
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
        $this->audit($request, $isGrant ? 'shop.item.grant' : 'shop.item.revoke', 'player', $steamId, ['item' => $id] + ($isGrant ? [] : ['before' => $had]));

        return $this->back($steamId, $isGrant ? 'Granted. They equip it in game with !inventory.' : 'Revoked.');
    }

    public function catalog(string $module = '', string $config = '', ?string $error = null): Response
    {
        $this->require('shop.catalog');
        $catalog = $this->c->get(Catalog::class);

        return $this->view('shop::catalog', [
            'sources' => $catalog->sources(),
            'items' => $catalog->items(),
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
            return $this->catalog($module, $request->post('config'), $e->getMessage());
        }
        $this->audit($request, 'shop.catalog', 'module', $module, ['do' => $request->post('do') ?: 'import', 'before' => $before, 'items' => count($catalog->items())]);

        return $this->to('shop.catalog', flash: 'Saved. The shop has ' . count($catalog->items()) . ' items.');
    }

    private function player(Request $request): string
    {
        return SteamId::parse($request->post('steamid')) ?? throw HttpException::notFound('That is not a SteamID.');
    }

    private function name(string $steamId): string
    {
        return PlayerController::names($this->c->get(Hooks::class), [$steamId])[$steamId] ?? $steamId;
    }

    private function refuse(Refused $no, string $steamId): Response
    {
        return $this->back($steamId, $this->c->get(Translator::class)->get("shop.no.$no->reason", $no->values), 'danger');
    }

    private function back(string $steamId, string $flash, string $tone = 'success'): Response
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
