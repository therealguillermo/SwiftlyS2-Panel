<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Core\Http\{HttpException, Request, Response, Router};
use PHPUnit\Framework\TestCase;

final class RouterTest extends TestCase
{
    private function router(string $base = '', bool $rewrite = true): Router
    {
        $router = new Router($base, $rewrite);
        $ok = static fn (Request $r, array $p): Response => new Response(json_encode($p) ?: '');
        $router->get('home', '/', $ok);
        $router->get('player', '/player/{steamid:\d+}', $ok);
        $router->post('theme.save', '/admin/theme', $ok, 'panel.theme');

        return $router;
    }

    public function testMatchesParametersAndHead(): void
    {
        [$route, $params] = $this->router()->match(new Request('HEAD', '/player/76561198000000001'));
        self::assertSame('player', $route->name);
        self::assertSame(['steamid' => '76561198000000001'], $params);
    }

    public function testWrongMethodIs405AndUnknownPathIs404(): void
    {
        foreach ([['GET', '/admin/theme', 405], ['GET', '/player/abc', 404]] as [$method, $path, $status]) {
            try {
                $this->router()->match(new Request($method, $path));
                self::fail("$path matched");
            } catch (HttpException $e) {
                self::assertSame($status, $e->status);
            }
        }
    }

    public function testLinksWorkInASubfolderWithAndWithoutRewriting(): void
    {
        self::assertSame('/panel/player/7?tab=weapons', $this->router('/panel')->url('player', ['steamid' => 7], ['tab' => 'weapons']));
        self::assertSame(
            '/panel/index.php?r=%2Fplayer%2F7&tab=weapons',
            $this->router('/panel', false)->url('player', ['steamid' => 7], ['tab' => 'weapons']),
        );
    }

    public function testAGetFormKeepsItsRouteWithoutRewriting(): void
    {
        self::assertSame(
            '<form method="get" action="/panel/player/7" class="x">',
            (string) $this->router('/panel')->getForm('player', ['steamid' => 7], 'x'),
        );
        self::assertSame(
            '<form method="get" action="/index.php" class=""><input type="hidden" name="r" value="/player/7">',
            (string) $this->router('', false)->getForm('player', ['steamid' => 7]),
        );
    }

    public function testRequestFindsItsPathEitherWay(): void
    {
        [$get, $server] = [$_GET, $_SERVER];
        try {
            $_SERVER = ['SCRIPT_NAME' => '/panel/index.php', 'REQUEST_URI' => '/panel/servers/?a=1', 'REQUEST_METHOD' => 'GET'];
            $_GET = ['a' => '1'];
            self::assertSame('/servers', Request::fromGlobals()->path);
            $_GET = ['r' => '/servers', 'a' => '1'];
            self::assertSame(['/servers', ['a' => '1']], [Request::fromGlobals()->path, Request::fromGlobals()->query]);
        } finally {
            [$_GET, $_SERVER] = [$get, $server];
        }
    }
}
