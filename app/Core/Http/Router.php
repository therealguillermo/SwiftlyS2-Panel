<?php

declare(strict_types=1);

namespace App\Core\Http;

use App\Core\View\Raw;
use Closure;
use InvalidArgumentException;

defined('SP_ROOT') || exit;

/** Named routes: '/player/{steamid}', with {name:regex} to narrow a parameter. */
final class Router
{
    /** @var array<string, Route> */
    private array $routes = [];

    public function __construct(private readonly string $base = '', private readonly bool $rewrite = true)
    {
    }

    /** @param Closure(Request, array<string, string>): Response $handler */
    public function get(string $name, string $pattern, Closure $handler, ?string $permission = null): void
    {
        $this->add(new Route($name, 'GET', $pattern, $handler, $permission));
    }

    /** @param Closure(Request, array<string, string>): Response $handler */
    public function post(string $name, string $pattern, Closure $handler, ?string $permission = null): void
    {
        $this->add(new Route($name, 'POST', $pattern, $handler, $permission));
    }

    private function add(Route $route): void
    {
        if (isset($this->routes[$route->name])) {
            throw new InvalidArgumentException("The route name {$route->name} is taken.");
        }
        $this->routes[$route->name] = $route;
    }

    public function has(string $name): bool
    {
        return isset($this->routes[$name]);
    }

    /**
     * @return array{Route, array<string, string>}
     * @throws HttpException 404, or 405 when only the method is wrong
     */
    public function match(Request $request): array
    {
        $method = $request->method === 'HEAD' ? 'GET' : $request->method;
        $pathExists = false;
        foreach ($this->routes as $route) {
            if (!preg_match(self::regex($route->pattern), $request->path, $found)) {
                continue;
            }
            if ($route->method === $method) {
                return [$route, array_filter($found, is_string(...), ARRAY_FILTER_USE_KEY)];
            }
            $pathExists = true;
        }
        throw $pathExists ? new HttpException(405, 'This address does not accept that kind of request.') : HttpException::notFound();
    }

    /**
     * @param array<string, string|int> $params
     * @param array<string, string|int> $query
     */
    public function url(string $name, array $params = [], array $query = []): string
    {
        $route = $this->routes[$name] ?? throw new InvalidArgumentException("There is no route named $name.");
        $path = preg_replace_callback('/\{(\w+)(?::[^}]+)?\}/', static function (array $m) use ($params, $name): string {
            return rawurlencode((string) ($params[$m[1]] ?? throw new InvalidArgumentException("The route $name needs {$m[1]}.")));
        }, $route->pattern);

        return $this->path((string) $path, $query);
    }

    /** @param array<string, string|int> $query */
    public function path(string $path, array $query = []): string
    {
        if (!$this->rewrite) {
            return $this->base . '/index.php?' . http_build_query(['r' => rawurldecode($path)] + $query);
        }

        return $this->base . $path . ($query === [] ? '' : '?' . http_build_query($query));
    }

    /**
     * The opening tag of a GET form. Browsers drop the query of its action, so without rewriting the route has to be a field.
     *
     * @param array<string, string|int> $params
     */
    public function getForm(string $name, array $params = [], string $class = ''): Raw
    {
        $e = static fn (string $v): string => htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
        [$action, $query] = explode('?', $this->url($name, $params), 2) + [1 => ''];
        parse_str($query, $fields);
        $route = is_string($fields['r'] ?? null) ? '<input type="hidden" name="r" value="' . $e($fields['r']) . '">' : '';

        return new Raw('<form method="get" action="' . $e($action) . '" class="' . $e($class) . '">' . $route);
    }

    /** A file on disk, which never goes through index.php. */
    public function asset(string $file): string
    {
        return $this->base . '/' . ltrim($file, '/');
    }

    private static function regex(string $pattern): string
    {
        $regex = '';
        $at = 0;
        preg_match_all('/\{(\w+)(?::([^}]+))?\}/', $pattern, $m, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
        foreach ($m as $p) {
            $regex .= preg_quote(substr($pattern, $at, $p[0][1] - $at), '#') . "(?<{$p[1][0]}>" . ($p[2][0] ?? '[^/]+') . ')';
            $at = $p[0][1] + strlen($p[0][0]);
        }

        return '#^' . $regex . preg_quote(substr($pattern, $at), '#') . '$#Du';
    }
}
