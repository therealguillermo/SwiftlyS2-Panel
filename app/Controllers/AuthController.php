<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth\{Authenticator, Session, SteamOpenId};
use App\Core\Config;
use App\Core\Http\{HttpException, Request, Response, Router};
use App\Core\Steam\SteamProfiles;
use App\Core\Support\{Log, RateLimit};
use RuntimeException;
use Throwable;

defined('SP_ROOT') || exit;

/** Sign-in through Steam (POC §9.1). */
final class AuthController extends Controller
{
    /** Within five minutes. Visitors behind one proxy or school share an address, so it is not tight. */
    private const int STARTS = 30;

    public function start(Request $request): Response
    {
        $this->c->get(RateLimit::class)->check('sign-in', $request->ip(), self::STARTS, 300);
        $nonce = bin2hex(random_bytes(16));
        $session = $this->c->get(Session::class);
        $session->set('openid_nonce', $nonce);
        $session->set('openid_to', self::localPath($request->query('to')));
        $session->set('openid_remember', $request->query('remember') === '1');

        return Response::redirect($this->c->get(SteamOpenId::class)->startUrl($this->origin(), $this->callbackUrl($nonce)));
    }

    public function callback(Request $request): Response
    {
        $session = $this->c->get(Session::class);
        $nonce = $session->pull('openid_nonce'); // works once
        $to = $session->pull('openid_to');
        $remember = $session->pull('openid_remember') === true;
        if (!is_string($nonce) || !hash_equals($nonce, $request->query('nonce'))) {
            throw new HttpException(400, 'This sign-in was started in another browser or has already been used. Please try again.');
        }
        try {
            $steamId = $this->c->get(SteamOpenId::class)->verify($request->query, $this->callbackUrl($nonce));
        } catch (RuntimeException $e) {
            $this->c->get(Log::class)->error('sign-in', $e);
            throw new HttpException(502, 'Steam did not answer. Please try again in a moment.');
        }
        if ($steamId === null) {
            throw new HttpException(400, 'Steam did not confirm this sign-in.');
        }
        if (!$this->c->get(Authenticator::class)->signIn($steamId, $request->ip(), $remember ? $request->header('User-Agent') : null)) {
            throw new HttpException(403, 'This account is locked out of the panel.');
        }
        try {
            $profiles = $this->c->get(SteamProfiles::class);
            $profiles->hasKey() && $profiles->refresh([$steamId], 4); // their name and picture on the first page already
        } catch (Throwable $e) {
            $this->c->get(Log::class)->error('sign-in', $e); // the scheduler asks again
        }

        return Response::redirect(is_string($to) ? $to : $this->c->get(Router::class)->url('home'));
    }

    public function signOut(): Response
    {
        $this->c->get(Authenticator::class)->signOut();

        return $this->to('home');
    }

    private function origin(): string
    {
        $url = parse_url($this->c->get(Config::class)->string('app.url'));
        if (!is_array($url) || !isset($url['scheme'], $url['host'])) {
            throw new HttpException(500, 'app.url in config/config.php must be the panel\'s address.');
        }

        return "{$url['scheme']}://{$url['host']}" . (isset($url['port']) ? ":{$url['port']}" : '');
    }

    /** From app.url and never the Host header, which the visitor chooses. */
    private function callbackUrl(string $nonce): string
    {
        return $this->origin() . $this->c->get(Router::class)->url('auth.callback', [], ['nonce' => $nonce]);
    }

    /** A path on this site, or null. '//host' and '/\host' are other sites to a browser. */
    public static function localPath(string $to): ?string
    {
        return preg_match('#^/(?![/\\\\])[^\\\\\x00-\x1f]*$#D', $to) ? $to : null;
    }
}
