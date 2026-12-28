<?php

declare(strict_types=1);

namespace Modules\Shop;

use App\Controllers\{Controller, PlayerController};
use App\Core\Http\{HttpException, Request, Response};
use App\Core\I18n\Translator;
use App\Core\Module\Hooks;
use App\Core\Support\{Money, SteamId};
use Closure;

defined('SP_ROOT') || exit;

/** The shop as players see it. */
final class ShopController extends Controller
{
    private const string USE = 'shop.use';

    public function index(Request $request): Response
    {
        $items = array_filter($this->c->get(Catalog::class)->items(), static fn (Item $i): bool => $i->isEnabled);
        $categories = [];
        foreach ($items as $item) {
            $categories[$item->category] = ($categories[$item->category] ?? 0) + 1;
        }
        $category = $request->query('category');
        if ($category !== '' && !isset($categories[$category])) {
            throw HttpException::notFound('shop.nocategory');
        }

        return $this->view('shop::index', $this->common() + [
            'items' => $category === '' ? $items : array_filter($items, static fn (Item $i): bool => $i->category === $category),
            'categories' => $categories,
            'category' => $category,
            'rewards' => $this->c->get(Catalog::class)->rewards(),
        ]);
    }

    public function item(Request $request): Response
    {
        $item = $this->c->get(Catalog::class)->item($request->query('id'));
        if ($item === null) {
            throw HttpException::notFound('shop.noitem');
        }
        $common = $this->common();
        $steamId = $common['steamId'];

        return $this->view('shop::item', $common + [
            'item' => $item,
            'sellPrice' => $this->c->get(Rules::class)->sellPrice($item),
            'whyNotBuy' => $steamId === null ? null : $this->shop()->whyNotBuy($steamId, $item),
            'whyNotSell' => $steamId === null ? null : $this->shop()->whyNotSell($steamId, $item),
        ]);
    }

    public function inventory(): Response
    {
        $this->steamId();

        return $this->view('shop::inventory', $this->common() + ['items' => $this->c->get(Catalog::class)->items()]);
    }

    public function credits(): Response
    {
        $ledger = $this->c->get(Ledger::class);

        return $this->view(
            'shop::credits',
            $this->common() + ['entries' => $ledger->of($this->steamId()), 'isKept' => $ledger->isKept(), 'rules' => $this->c->get(Rules::class)],
        );
    }

    public function buy(Request $request): Response
    {
        $steamId = $this->steamId();
        $id = $request->post('id');
        try {
            $this->agreed($request, $id, static fn (Item $i, Rules $r): int => $i->price);
            $item = $this->shop()->buy($steamId, $this->user()->name, $id);
        } catch (Refused $no) {
            return $this->refuse($no, 'shop.item', ['id' => $id]);
        }
        $this->audit($request, 'shop.buy', 'item', $item->id, ['price' => $item->price]);

        return $this->to('shop.inventory', flash: $this->text('shop.bought', ['item' => $item->name]));
    }

    public function sell(Request $request): Response
    {
        $steamId = $this->steamId();
        $id = $request->post('id');
        try {
            $this->agreed($request, $id, static fn (Item $i, Rules $r): int => $r->sellPrice($i));
            $price = $this->shop()->sell($steamId, $this->user()->name, $id);
        } catch (Refused $no) {
            return $this->refuse($no, 'shop.item', ['id' => $id]);
        }
        $this->audit($request, 'shop.sell', 'item', Catalog::id($id), ['price' => $price]);

        return $this->to('shop.inventory', flash: $this->text('shop.sold', ['price' => number_format($price)]));
    }

    public function gift(Request $request): Response
    {
        $from = $this->steamId();
        $to = SteamId::parse($request->post('steamid'));
        $credits = self::whole($request->post('credits'));
        $name = $to === null ? null : PlayerController::names($this->c->get(Hooks::class), [$to])[$to] ?? null;
        try {
            // Credits sent to a mistyped SteamID would be gone, so only to someone who has played here.
            $to !== null && $name !== null || throw new Refused('nobody');
            $credits !== null || throw new Refused('amount');
            $this->shop()->gift($from, $this->user()->name, $to, $name, $credits);
        } catch (Refused $no) {
            return $this->refuse($no, 'shop.credits');
        }
        $this->audit($request, 'shop.gift', 'player', $to, ['credits' => $credits]);

        return $this->to('shop.credits', flash: $this->text('shop.gifted', ['credits' => number_format($credits), 'name' => $name]));
    }

    /** ShopCore moves whole credits only. */
    public static function whole(string $text): ?int
    {
        return preg_match('/^[1-9]\d{0,8}$/D', trim($text)) === 1 ? (int) trim($text) : null;
    }

    /** @return array{look: Look, allowsGifts: bool, steamId: ?string, balance: ?string, owned: array<array-key, Owned>, wait: ?Refused} what every page of the shop shows about the player */
    private function common(): array
    {
        $steamId = $this->user()->can(self::USE) ? $this->user()->steamId : null;

        return [
            'look' => $this->c->get(Look::class),
            'allowsGifts' => $this->c->get(Rules::class)->allowsGifts,
            'steamId' => $steamId,
            'balance' => $steamId === null ? null : Money::format($this->shop()->credits($steamId)),
            'owned' => $steamId === null ? [] : $this->c->get(Inventory::class)->of($steamId),
            'wait' => $steamId === null ? null : $this->shop()->whyWait($steamId),
        ];
    }

    /**
     * Staff can change a price while a player looks at it.
     *
     * @param Closure(Item, Rules): int $price
     * @throws Refused
     */
    private function agreed(Request $request, string $id, Closure $price): void
    {
        $item = $this->c->get(Catalog::class)->item($id) ?? throw new Refused('gone');
        if ($request->post('price') !== (string) $price($item, $this->c->get(Rules::class))) {
            throw new Refused('changed');
        }
    }

    /** @param array<string, string> $query */
    private function refuse(Refused $no, string $route, array $query = []): Response
    {
        if ($no->reason === 'gone') {
            [$route, $query] = ['shop.index', []];
        }

        return $this->to($route, [], $this->text("shop.no.$no->reason", $no->values), 'danger', $query);
    }

    private function steamId(): string
    {
        $this->user()->can(self::USE) || throw HttpException::forbidden(self::USE);

        return $this->user()->steamId ?? throw HttpException::forbidden(self::USE);
    }

    /** @param array<string, string|int> $values */
    private function text(string $key, array $values = []): string
    {
        return $this->c->get(Translator::class)->get($key, $values);
    }

    private function shop(): Shop
    {
        return $this->c->get(Shop::class);
    }
}
