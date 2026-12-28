<?php

declare(strict_types=1);

namespace Modules\Economy;

use App\Controllers\{Controller, PlayerController};
use App\Core\Access\Presence;
use App\Core\Http\{HttpException, Request, Response};
use App\Core\I18n\Phrase;
use App\Core\Module\{Hooks, ModuleManager};
use App\Core\Support\{Cache, Money, SteamId};

defined('SP_ROOT') || exit;

final class WalletController extends Controller
{
    public const string MANAGE = 'economy.manage';

    /** Who has the most in one wallet. */
    public function index(Request $request, string $wallet = ''): Response
    {
        $this->isPublic() || $this->user()->can(self::MANAGE) || throw HttpException::forbidden(self::MANAGE);

        return $this->view('economy::index', $this->list($request, $wallet, 30));
    }

    public function manage(Request $request): Response
    {
        $this->require();

        return $this->view('economy::manage', $this->list($request, $request->query('wallet')));
    }

    public function change(Request $request): Response
    {
        $this->require();
        $steamId = SteamId::parse($request->post('steamid'));
        $wallet = $request->post('wallet');
        $amount = Money::parse($request->post('amount'));
        $isTaking = $request->post('do') === 'take';
        if ($steamId === null || $amount === null || !in_array($wallet, $this->wallets()->kinds(), true)) {
            return $this->back($request, $steamId, $steamId === null ? 'error.notsteam' : 'economy.no.amount', 'danger');
        }
        if ($isTaking) {
            $wait = $this->c->get(Presence::class)->reasonToWait($steamId);
            if ($wait !== null) {
                return $this->back($request, $steamId, $wait, 'danger');
            }
            if (!$this->wallets()->take($steamId, $wallet, $amount)) {
                return $this->back(
                    $request,
                    $steamId,
                    new Phrase(
                        'economy.no.toolittle',
                        ['balance' => Money::format($this->wallets()->balance($steamId, $wallet)), 'wallet' => $wallet],
                    ),
                    'danger',
                );
            }
        } else {
            $this->wallets()->add($steamId, $wallet, $amount);
        }
        $balance = $this->wallets()->balance($steamId, $wallet);
        $this->audit(
            $request,
            $isTaking ? 'economy.take' : 'economy.add',
            'player',
            $steamId,
            ['wallet' => $wallet, 'amount' => Money::sql($amount), 'balance' => Money::sql($balance)],
        );

        return $this->back(
            $request,
            $steamId,
            new Phrase($isTaking ? 'economy.taken' : 'economy.added', ['balance' => Money::format($balance), 'wallet' => $wallet]),
        );
    }

    /** @return array<string, mixed> */
    private function list(Request $request, string $wallet, int $cacheSeconds = 0): array
    {
        $kinds = $this->wallets()->kinds();
        $wallet = $wallet === '' ? $kinds[0] ?? '' : $wallet;
        in_array($wallet, $kinds, true) || $kinds === [] || throw HttpException::notFound('economy.no.wallet');
        $page = max(1, min(100_000, (int) $request->query('page')));
        $top = fn (): array => $this->wallets()->top($wallet, $page);
        $found = $cacheSeconds === 0 ? $top() : $this->c->get(Cache::class)->remember("economy.$wallet.$page", $cacheSeconds, $top);

        return $found + [
            'kinds' => $kinds,
            'wallet' => $wallet,
            'page' => $page,
            'names' => PlayerController::names($this->c->get(Hooks::class), array_column($found['rows'], 'steamId')),
            'own' => $this->user()->steamId === null ? null : $this->wallets()->balance($this->user()->steamId, $wallet),
        ];
    }

    private function back(Request $request, ?string $steamId, string|Phrase $flash, string $tone = 'success'): Response
    {
        return $steamId !== null && $request->post('from') === 'player'
            ? $this->to('player', ['steamid' => $steamId], $flash, $tone, ['tab' => 'economy'])
            : $this->to('economy.manage', flash: $flash, tone: $tone);
    }

    private function require(): void
    {
        $this->user()->can(self::MANAGE) || throw HttpException::forbidden(self::MANAGE);
    }

    private function isPublic(): bool
    {
        return $this->c->get(ModuleManager::class)->settings('economy')->get('public') === true;
    }

    private function wallets(): Wallets
    {
        return $this->c->get(Wallets::class);
    }
}
