<?php

declare(strict_types=1);

namespace Tests\Auth;

use App\Core\Auth\Session;

final class MemorySession extends Session
{
    /** @var array<string, mixed> */
    public array $data = [];

    public function __construct()
    {
        parent::__construct('', '/', false);
    }

    public function get(string $key): mixed
    {
        return $this->data[$key] ?? null;
    }

    public function set(string $key, mixed $value): void
    {
        $this->data[$key] = $value;
    }

    public function pull(string $key): mixed
    {
        $value = $this->get($key);
        unset($this->data[$key]);

        return $value;
    }

    public function renew(): void
    {
        $this->data = [];
    }

    public function destroy(): void
    {
        $this->data = [];
    }
}
