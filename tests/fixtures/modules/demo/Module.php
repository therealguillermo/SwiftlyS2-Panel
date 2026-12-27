<?php

declare(strict_types=1);

namespace Modules\Demo;

use App\Core\Container;
use App\Core\Http\{Request, Response, Router};
use App\Core\Module\{Health, Hooks, ModuleInterface};

final class Module implements ModuleInterface
{
    public function register(Container $c): void
    {
        // nothing to register
    }

    public function routes(Router $r): void
    {
        $r->get('demo.index', '/demo', static fn (Request $q, array $p): Response => new Response('demo'));
    }

    public function hooks(Hooks $h): void
    {
        $h->on('player.search', static fn (string $q): array => [['7', 'demo ' . $q]]);
        $h->on('player.name', static fn (array $ids): array => throw new \RuntimeException('no names today'));
    }

    public function health(Health $h): void
    {
        $h->ok('fine');
    }
}
