<?php

declare(strict_types=1);

namespace Tests\Auth;

use App\Core\Auth\RememberMe;

final class MemoryRemember extends RememberMe
{
    public ?string $cookie = null;

    protected function token(): ?string
    {
        return $this->cookie;
    }

    protected function send(string $token, int $expires): void
    {
        $this->cookie = $expires > time() ? $token : null;
    }
}
