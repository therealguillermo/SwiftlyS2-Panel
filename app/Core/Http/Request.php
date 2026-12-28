<?php

declare(strict_types=1);

namespace App\Core\Http;

defined('SP_ROOT') || exit;

final readonly class Request
{
    /**
     * @param array<array-key, mixed> $query
     * @param array<array-key, mixed> $post
     * @param array<string, mixed> $server
     * @param array<array-key, mixed> $cookies
     * @param array<array-key, mixed> $files
     */
    public function __construct(
        public string $method,
        public string $path,
        public array $query = [],
        public array $post = [],
        public array $server = [],
        public array $cookies = [],
        public array $files = [],
    ) {
    }

    public static function fromGlobals(): self
    {
        $base = self::baseOf($_SERVER);
        $route = $_GET['r'] ?? null;
        if (is_string($route)) {
            $path = $route; // index.php?r=/servers, where rewriting is off
        } else {
            $path = rawurldecode((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH));
            if ($base !== '' && str_starts_with($path, $base . '/')) {
                $path = substr($path, strlen($base));
            }
            if ($path === '/index.php') {
                $path = '/';
            }
        }
        $query = $_GET;
        unset($query['r']);

        return new self(
            strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')),
            self::normalise($path),
            $query,
            $_POST,
            $_SERVER,
            $_COOKIE,
            $_FILES,
        );
    }

    /**
     * The sub-folder the panel is installed in, without a trailing slash: '' or '/panel'.
     *
     * @param array<string, mixed> $server
     */
    public static function baseOf(array $server): string
    {
        $dir = str_replace('\\', '/', dirname((string) ($server['SCRIPT_NAME'] ?? '/index.php')));

        return $dir === '/' || $dir === '.' ? '' : rtrim($dir, '/');
    }

    private static function normalise(string $path): string
    {
        return '/' . trim($path, '/');
    }

    public function isSafe(): bool
    {
        return in_array($this->method, ['GET', 'HEAD', 'OPTIONS'], true);
    }

    /** A query value as a string; arrays and missing keys give the default. */
    public function query(string $key, string $default = ''): string
    {
        $value = $this->query[$key] ?? null;

        return is_string($value) ? $value : $default;
    }

    public function post(string $key, string $default = ''): string
    {
        $value = $this->post[$key] ?? null;

        return is_string($value) ? $value : $default;
    }

    /** @return array<array-key, mixed> */
    public function postArray(string $key): array
    {
        $value = $this->post[$key] ?? null;

        return is_array($value) ? $value : [];
    }

    /** @return array{tmp_name: string, error: int, size: int}|null null when none was chosen */
    public function file(string $key): ?array
    {
        $file = $this->files[$key] ?? null;
        if (!is_array($file) || !is_string($file['tmp_name'] ?? null) || !is_int($file['error'] ?? null) || $file['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        return ['tmp_name' => $file['tmp_name'], 'error' => $file['error'], 'size' => (int) ($file['size'] ?? 0)];
    }

    public function header(string $name): string
    {
        $value = $this->server['HTTP_' . strtoupper(str_replace('-', '_', $name))] ?? '';

        return is_string($value) ? $value : '';
    }

    /** htmx swaps fragments, so it gets the page without its layout. */
    public function wantsFragment(): bool
    {
        return $this->header('HX-Request') === 'true' && $this->header('HX-History-Restore-Request') !== 'true';
    }

    /** The peer's address. Proxy headers are not trusted: any client can send them. */
    public function ip(): string
    {
        $ip = $this->server['REMOTE_ADDR'] ?? '';

        return is_string($ip) ? $ip : '';
    }

    public function isHttps(): bool
    {
        return !in_array(strtolower((string) ($this->server['HTTPS'] ?? '')), ['', 'off'], true);
    }
}
