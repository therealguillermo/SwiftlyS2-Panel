<?php

declare(strict_types=1);

namespace App\Core\Access;

use App\Core\Module\Hooks;

defined('SP_ROOT') || exit;

/**
 * Whether a player has certainly left. Economy and ShopCore keep a player in memory while they play, so credits taken
 * on the website could be spent again in game: the panel takes some only when this says so.
 */
final readonly class Presence
{
    public function __construct(private Hooks $hooks)
    {
    }

    /** Null when nobody can say. */
    public function isGone(string $steamId): ?bool
    {
        [$answers, $isComplete] = $this->hooks->ask('player.online', [$steamId]);

        return match (true) {
            in_array(true, $answers, true) => false,
            !$isComplete || $answers === [] => null,
            default => true,
        };
    }

    /** For staff: null when they are off every server, otherwise why the panel must wait. */
    public function reasonToWait(string $steamId): ?string
    {
        return match ($this->isGone($steamId)) {
            true => null,
            false => 'They are on a server, or were a moment ago. This has to wait until half a minute after they leave.',
            null => 'The panel cannot tell whether they are on a server now. That takes a module that knows, and one of those enabled is not sure.',
        };
    }
}
