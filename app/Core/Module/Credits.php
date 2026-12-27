<?php

declare(strict_types=1);

namespace App\Core\Module;

defined('SP_ROOT') || exit;

/**
 * Players' credits, wherever a plugin keeps them. A module that has them writes "provides": ["credits"] in its
 * module.json and registers itself as this service; one that spends them asks for it with "requires": { "services":
 * ["credits"] } and never names the other. Amounts are hundredths (Support\Money).
 *
 * Each change is one statement or one transaction, so that two at once both count. Whether the player is off the
 * servers, where a plugin may hold the balance in memory, is for the caller to ask Access\Presence.
 */
interface Credits
{
    /** Zero for a player or a wallet that does not exist. */
    public function balance(string $steamId, string $wallet): int;

    /** Also for a player who has no balance yet, and while they play. */
    public function add(string $steamId, string $wallet, int $hundredths): void;

    /** All of it or nothing: false when the balance is lower. */
    public function take(string $steamId, string $wallet, int $hundredths): bool;

    /** As much of it as there is. @return int what was taken */
    public function takeUpTo(string $steamId, string $wallet, int $hundredths): int;
}
