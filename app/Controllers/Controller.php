<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Audit, Container};
use App\Core\Auth\{Authenticator, Session, User};
use App\Core\Http\{Request, Response, Router};
use App\Core\I18n\{Phrase, Translator};
use App\Core\View\Engine;

defined('SP_ROOT') || exit;

/** @phpstan-import-type Value from Phrase */
abstract class Controller
{
    public function __construct(protected readonly Container $c)
    {
    }

    /** @param array<string, mixed> $data */
    protected function view(string $template, array $data = [], int $status = 200): Response
    {
        return new Response($this->c->get(Engine::class)->render($template, $data), $status);
    }

    protected function user(): User
    {
        return $this->c->get(Authenticator::class)->user();
    }

    /**
     * @param array<string, string> $params
     * @param string|Phrase $flash a translation key, or plain text
     * @param array<string, string|int> $query
     */
    protected function to(string $route, array $params = [], string|Phrase $flash = '', string $tone = 'success', array $query = []): Response
    {
        if ($flash !== '') {
            $this->c->get(Session::class)->set('flash', ['message' => $this->phrase($flash), 'tone' => $tone]);
        }

        return Response::redirect($this->c->get(Router::class)->url($route, $params, $query));
    }

    /**
     * For a message: templates have $t, which escapes.
     *
     * @param array<string, Value> $values
     */
    protected function phrase(string|Phrase $key, array $values = []): string
    {
        return $this->c->get(Translator::class)->get($key, $values);
    }

    /** @param array<string, mixed> $details */
    protected function audit(Request $request, string $action, string $type, string $id, array $details = []): void
    {
        $this->c->get(Audit::class)->record($this->user(), $request->ip(), $action, $type, $id, $details);
    }
}
