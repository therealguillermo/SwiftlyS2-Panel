<?php

declare(strict_types=1);

namespace Modules\Vipcore;

use App\Core\Support\Time;

defined('SP_ROOT') || exit;

/** One row of vip_users: a player's group on one server, or on all. Times are Unix seconds. */
final readonly class Grant
{
    public function __construct(
        public string $steamId,
        public string $name,
        public string $group,
        public int $server,
        public int $expires,
        public int $granted,
    ) {
    }

    public function isGlobal(): bool
    {
        return $this->server === 0;
    }

    public function isActive(): bool
    {
        return $this->expires === 0 || $this->expires > intdiv(Time::nowMs(), 1000);
    }

    /** Milliseconds, as the formatter takes them. */
    public function left(): int
    {
        return max(0, $this->expires - intdiv(Time::nowMs(), 1000)) * 1000;
    }
}
