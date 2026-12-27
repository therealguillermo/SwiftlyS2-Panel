<?php

declare(strict_types=1);

namespace Modules\Shop;

use App\Core\Module\ModuleSettings;
use App\Core\Support\Jsonc;

defined('SP_ROOT') || exit;

/** What the operator's shopcore.jsonc says, with ShopCore's own defaults for what it leaves out. */
final readonly class Rules
{
    public string $wallet;
    public bool $allowsSelling;
    public float $refundRatio;
    public bool $allowsGifts;
    public int $minimumGift;
    public bool $allowsSelfGift;
    /** Removing more than there is takes everything, instead of being refused. */
    public bool $clampsRemoval;

    public function __construct(ModuleSettings $settings)
    {
        $file = $settings->get('config');
        $main = Jsonc::at($file, 'Main') ?? $file;
        $bool = static fn (bool $default, string ...$path): bool => is_bool($v = Jsonc::at($main, ...$path)) ? $v : $default;
        $wallet = Jsonc::at($main, 'Credits', 'WalletName');
        $ratio = Jsonc::at($main, 'Behavior', 'DefaultSellRefundRatio');
        $minimum = Jsonc::at($main, 'Credits', 'Transfer', 'MinimumAmount');

        $this->wallet = is_string($wallet) && trim($wallet) !== '' ? trim($wallet) : 'credits';
        $this->allowsSelling = $bool(true, 'Behavior', 'AllowSelling');
        $this->refundRatio = min(1.0, max(0.0, is_numeric($ratio) ? (float) $ratio : 0.5));
        $this->allowsGifts = $bool(true, 'Credits', 'Transfer', 'Enabled');
        $this->minimumGift = max(1, is_numeric($minimum) ? (int) $minimum : 1);
        $this->allowsSelfGift = $bool(false, 'Credits', 'Transfer', 'AllowSelfTransfer');
        $this->clampsRemoval = $bool(true, 'Credits', 'AdminAdjustments', 'ClampRemovalToAvailableBalance');
    }

    /** ShopCore's ResolveSellPrice. Zero cannot be sold for, there or here. */
    public function sellPrice(Item $item): int
    {
        return $item->sellPrice ?? (int) round($item->price * $this->refundRatio);
    }
}
