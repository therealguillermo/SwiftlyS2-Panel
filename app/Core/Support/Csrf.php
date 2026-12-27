<?php

declare(strict_types=1);

namespace App\Core\Support;

use App\Core\Auth\Session;
use App\Core\Http\{HttpException, Request};

defined('SP_ROOT') || exit;

/** One token per session, in a form field or, from htmx, a header. */
final readonly class Csrf
{
    public const string FIELD = '_token';

    public function __construct(private Session $session)
    {
    }

    public function token(): string
    {
        $token = $this->session->get('csrf');
        if (!is_string($token)) {
            $token = bin2hex(random_bytes(32));
            $this->session->set('csrf', $token);
        }

        return $token;
    }

    /** @throws HttpException */
    public function check(Request $request): void
    {
        $token = $this->session->get('csrf');
        $sent = $request->post(self::FIELD) ?: $request->header('X-CSRF-Token');
        if (!is_string($token) || $sent === '' || !hash_equals($token, $sent)) {
            throw new HttpException(419, 'This page was open for too long. Go back, reload it and try again.');
        }
    }
}
