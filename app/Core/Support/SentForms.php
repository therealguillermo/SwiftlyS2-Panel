<?php

declare(strict_types=1);

namespace App\Core\Support;

use App\Core\Auth\Session;
use App\Core\Http\{Request, Response};

defined('SP_ROOT') || exit;

/**
 * Carries out each form once, however often it is sent: a double click would otherwise ban or pay twice. PHP keeps a
 * session's requests waiting for each other, so the second one sees what the first one did.
 */
final readonly class SentForms
{
    public const string FIELD = '_form';
    private const string KEY = 'sent';
    private const int KEEP = 50;

    public function __construct(private Session $session)
    {
    }

    /** For one form on one page. */
    public function id(): string
    {
        return bin2hex(random_bytes(12));
    }

    /** Where the same form led when it was carried out; null when it has not been. */
    public function earlier(Request $request): ?Response
    {
        $key = self::key($request);
        $url = $key === null ? null : ($this->all()[$key] ?? null);

        return $url === null ? null : Response::redirect($url);
    }

    /** Only a redirect counts: anything else shows the form again, or an error after which it may be sent again. */
    public function remember(Request $request, Response $response): void
    {
        $key = self::key($request);
        $url = $response->headers['Location'] ?? null;
        // Signing out ends the session, and this must not begin another.
        if ($key === null || $url === null || $this->session->get('csrf') === null) {
            return;
        }
        $this->session->set(self::KEY, array_slice([$key => $url] + $this->all(), 0, self::KEEP, true));
    }

    /** @return array<string, string> */
    private function all(): array
    {
        $all = $this->session->get(self::KEY);

        /** @var array<string, string> */
        return is_array($all) ? $all : [];
    }

    /** With what was filled in: whoever goes back and changes it means something new. */
    private static function key(Request $request): ?string
    {
        if ($request->post(self::FIELD) === '') {
            return null;
        }
        $files = array_map(static function (mixed $file): mixed {
            $path = is_array($file) ? $file['tmp_name'] ?? '' : '';

            return is_string($path) && is_file($path) ? hash_file('sha256', $path) : null;
        }, $request->files);

        return 'f' . hash('sha256', serialize([$request->path, $request->post, $files]));
    }
}
