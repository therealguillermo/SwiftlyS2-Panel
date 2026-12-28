<?php

declare(strict_types=1);

namespace Modules\Shop;

use App\Core\Access\{Permissions, Presence};
use App\Core\Module\Credits;
use App\Core\Support\Money;
use Closure;
use Throwable;

defined('SP_ROOT') || exit;

/**
 * Buying, selling and moving credits by ShopCore's rules (POC §8.6). The item and the credits are in two databases
 * that no transaction spans, so each action has an order in which a failure can be put right.
 *
 * ShopCore and Economy keep a player in memory while they play, so all but giving credits waits until they are gone.
 */
final readonly class Shop
{
    /** @param Closure(string): list<string> $permissions a player's in-game permissions */
    public function __construct(
        private Catalog $catalog,
        private Rules $rules,
        private Inventory $inventory,
        private Credits $wallets,
        private Ledger $ledger,
        private Presence $presence,
        private Closure $permissions,
    ) {
    }

    /** What keeps a player from buying it, or null. */
    public function whyNotBuy(string $steamId, Item $item): ?Refused
    {
        return match (true) {
            !$item->isEnabled => new Refused('gone'),
            !$item->isForWeb() => new Refused('ingame'),
            $item->permission !== '' && !Permissions::any(($this->permissions)($steamId), $item->permission) => new Refused('permission', ['permission' => $item->permission]),
            isset($this->inventory->of($steamId)[$item->id]) => new Refused('owned'),
            $this->credits($steamId) < $item->price * 100 => new Refused(
                'credits',
                ['missing' => Money::format($item->price * 100 - $this->credits($steamId))],
            ),
            default => $this->whyWait($steamId),
        };
    }

    public function whyNotSell(string $steamId, Item $item): ?Refused
    {
        return match (true) {
            !$this->rules->allowsSelling, !$item->canBeSold, !$item->isKept(), $this->rules->sellPrice($item) <= 0 => new Refused('nosale'),
            !isset($this->inventory->of($steamId)[$item->id]) => new Refused('notowned'),
            default => $this->whyWait($steamId),
        };
    }

    /** @throws Refused */
    public function buy(string $steamId, string $name, string $id): Item
    {
        $item = $this->find($id);
        $this->stop($this->whyNotBuy($steamId, $item));
        $price = $item->price * 100;
        $this->wallets->take($steamId, $this->rules->wallet, $price) || throw new Refused(
            'credits',
            ['missing' => Money::format(max(1, $price - $this->credits($steamId)))],
        );
        try {
            // Two clicks at once both pay; the row lock lets only one have it.
            $this->inventory->give($steamId, $item->id) || throw new Refused('owned');
        } catch (Throwable $e) {
            $this->wallets->add($steamId, $this->rules->wallet, $price);
            throw $e;
        }
        $this->ledger->record($steamId, $name, 'purchase', $price, $this->credits($steamId), $item);

        return $item;
    }

    /**
     * @throws Refused
     * @return int the credits it gave
     */
    public function sell(string $steamId, string $name, string $id): int
    {
        $item = $this->find($id);
        $this->stop($this->whyNotSell($steamId, $item));
        $keys = $this->inventory->take($steamId, $item->id) ?? throw new Refused('notowned');
        $price = $this->rules->sellPrice($item);
        try {
            $this->wallets->add($steamId, $this->rules->wallet, $price * 100);
        } catch (Throwable $e) {
            $this->inventory->putBack($steamId, $keys);
            throw $e;
        }
        $this->ledger->record($steamId, $name, 'sell', $price * 100, $this->credits($steamId), $item);

        return $price;
    }

    /** @throws Refused */
    public function gift(string $from, string $fromName, string $to, string $toName, int $credits): void
    {
        $this->rules->allowsGifts || throw new Refused('nogifts');
        $from !== $to || $this->rules->allowsSelfGift || throw new Refused('self');
        $credits >= $this->rules->minimumGift || throw new Refused('minimum', ['least' => $this->rules->minimumGift]);
        $this->stop($this->whyWait($from));
        $amount = $credits * 100;
        $this->wallets->take($from, $this->rules->wallet, $amount) || throw new Refused(
            'credits',
            ['missing' => Money::format(max(1, $amount - $this->credits($from)))],
        );
        $left = $this->credits($from);
        try {
            $this->wallets->add($to, $this->rules->wallet, $amount);
        } catch (Throwable $e) {
            $this->wallets->add($from, $this->rules->wallet, $amount);
            throw $e;
        }
        $this->ledger->record($from, $fromName, 'credits_subtract', $amount, $left);
        $this->ledger->record($to, $toName, 'credits_add', $amount, $this->credits($to));
    }

    /** Staff; works at any time. */
    public function giveCredits(string $steamId, string $name, int $credits): void
    {
        $this->wallets->add($steamId, $this->rules->wallet, $credits * 100);
        $this->ledger->record($steamId, $name, 'credits_add', $credits * 100, $this->credits($steamId));
    }

    /**
     * Staff.
     *
     * @throws Refused
     * @return int hundredths that were taken: at most what there was, when ShopCore's config clamps
     */
    public function removeCredits(string $steamId, string $name, int $credits): int
    {
        $this->stop($this->whyWait($steamId));
        $taken = $this->rules->clampsRemoval
            ? $this->wallets->takeUpTo($steamId, $this->rules->wallet, $credits * 100)
            : ($this->wallets->take($steamId, $this->rules->wallet, $credits * 100) ? $credits * 100 : 0);
        $taken > 0 || throw new Refused('toolittle', ['balance' => Money::format($this->credits($steamId))]);
        $this->ledger->record($steamId, $name, 'credits_subtract', $taken, $this->credits($steamId));

        return $taken;
    }

    /**
     * Staff; free, and ShopCore has no ledger action for it.
     *
     * @throws Refused
     */
    public function grant(string $steamId, string $id): Item
    {
        $item = $this->find($id);
        $item->isKept() || throw new Refused('ingame');
        $this->stop($this->whyWait($steamId));
        $this->inventory->give($steamId, $item->id) || throw new Refused('owned');

        return $item;
    }

    /**
     * Staff; also for an item that is no longer in the catalog.
     *
     * @return array<array-key, mixed> the keys that were there
     * @throws Refused
     */
    public function revoke(string $steamId, string $id): array
    {
        $this->stop($this->whyWait($steamId));

        return $this->inventory->take($steamId, Catalog::id($id)) ?? throw new Refused('notowned');
    }

    /** In hundredths. */
    public function credits(string $steamId): int
    {
        return $this->wallets->balance($steamId, $this->rules->wallet);
    }

    public function whyWait(string $steamId): ?Refused
    {
        return match ($this->presence->isGone($steamId)) {
            true => null,
            false => new Refused('playing'),
            null => new Refused('unknown'),
        };
    }

    private function find(string $id): Item
    {
        return $this->catalog->item($id) ?? throw new Refused('gone');
    }

    private function stop(?Refused $reason): void
    {
        if ($reason !== null) {
            throw $reason;
        }
    }
}
