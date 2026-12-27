<?php

declare(strict_types=1);

namespace App\Core\Http;

defined('SP_ROOT') || exit;

final class Response
{
    /**
     * No inline script or style anywhere, so an injected one never runs (POC §15). data: is Bootstrap's own SVGs. The hosts
     * serve avatars and item images; the last one the newest items', which Steam's CDN does not have yet.
     */
    private const string CSP = "default-src 'self'; img-src 'self' data: https://avatars.steamstatic.com https://community.akamai.steamstatic.com"
        . " https://community.cloudflare.steamstatic.com https://cdn.steamstatic.com https://raw.githubusercontent.com; object-src 'none'; base-uri 'none'; frame-ancestors 'none';"
        . " form-action 'self' https://steamcommunity.com";

    /** @param array<string, string> $headers */
    public function __construct(
        public readonly string $body = '',
        public readonly int $status = 200,
        public readonly array $headers = ['Content-Type' => 'text/html; charset=utf-8'],
    ) {
    }

    public static function redirect(string $url, int $status = 303): self
    {
        return new self('', $status, ['Location' => $url]);
    }

    /** SteamIDs must already be strings here: they exceed what a JavaScript number holds. */
    public static function json(mixed $data, int $status = 200): self
    {
        return new self(
            json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            $status,
            ['Content-Type' => 'application/json; charset=utf-8'],
        );
    }

    /** @return array<string, string> */
    public function allHeaders(): array
    {
        return $this->headers + [
            'Content-Security-Policy' => self::CSP,
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'same-origin',
            'Cache-Control' => 'no-store',
        ];
    }

    public function send(): void
    {
        http_response_code($this->status);
        foreach ($this->allHeaders() as $name => $value) {
            header("$name: $value");
        }
        echo $this->body;
    }
}
