<?php

declare(strict_types=1);

namespace Modules\Broken;

use App\Core\Container;
use App\Core\Http\{Request, Response, Router};
use App\Core\Module\{Health, Hooks, ModuleInterface};

final class Module implements ModuleInterface
{
    public function register(Container $c): void
    {
        throw new \RuntimeException("boom");
    }

    public function routes(Router $r): void
    {
        $r->get('broken.index', '/broken', static fn (Request $q, array $p): Response => new Response('broken'));
    }

    public function hooks(Hooks $h): void
    {
        $h->on('player.search', static fn (string $q): array => [['7', 'broken ' . $q]]);
        $h->on('player.name', static fn (array $ids): array => throw new \RuntimeException('no names today'));
    }

    public function health(Health $h): void
    {
        $h->ok('fine');
    }
}
