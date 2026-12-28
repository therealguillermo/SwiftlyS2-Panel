<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth\{Authenticator, RememberMe, Users};
use App\Core\Http\{HttpException, Request, Response, Router};
use App\Core\I18n\Translator;

defined('SP_ROOT') || exit;

/** What a player sets for themselves: language, privacy, and the devices that stay signed in. */
final class AccountController extends Controller
{
    public function show(): Response
    {
        if ($this->user()->isGuest()) {
            $router = $this->c->get(Router::class);

            return Response::redirect($router->url('auth.steam', [], ['to' => $router->url('account')]));
        }
        $row = $this->c->get(Users::class)->find($this->id()) ?? [];
        $remember = $this->c->get(RememberMe::class);

        return $this->view('pages/account', [
            'ownLocale' => $row['locale'] ?? null,
            'isPrivate' => (bool) ($row['profile_private'] ?? false),
            'locales' => $this->c->get(Translator::class)->available(),
            'devices' => $remember->devices($this->id()),
            'current' => $remember->currentId(),
        ]);
    }

    public function save(Request $request): Response
    {
        $id = $this->id();
        $locale = $request->post('locale');
        if ($locale !== '' && !isset($this->c->get(Translator::class)->available()[$locale])) {
            return $this->to('account', flash: $this->phrase('account.nolanguage'), tone: 'danger');
        }
        $this->c->get(Users::class)->prefer($id, $locale === '' ? null : $locale, $request->post('private') === '1');
        if ($locale !== '') {
            $this->c->get(Translator::class)->setLocale($locale); // the message is in the new one already
        }

        return $this->to('account', flash: $this->phrase('account.saved'));
    }

    public function forget(Request $request): Response
    {
        $device = $request->post('device');
        $id = $this->id();
        $remember = $this->c->get(RememberMe::class);
        $isThis = $device === '' || $device === $remember->currentId();
        $remember->forget($id, $device === '' ? null : $device);
        if ($isThis) {
            $this->c->get(Authenticator::class)->signOut();

            return $this->to('home');
        }

        return $this->to('account', flash: $this->phrase('account.forgotten'));
    }

    private function id(): int
    {
        return $this->user()->id ?? throw HttpException::forbidden('profile.edit');
    }
}
