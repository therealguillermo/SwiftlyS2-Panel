<?php

declare(strict_types=1);

namespace App\Core\Auth;

use App\Core\Support\{HttpClient, SteamId};

defined('SP_ROOT') || exit;

/** Steam's OpenID 2.0 sign-in (POC §9.1). No API key is needed. */
final readonly class SteamOpenId
{
    private const string ENDPOINT = 'https://steamcommunity.com/openid/login';
    private const string NS = 'http://specs.openid.net/auth/2.0';

    /** What Steam must have signed for the answer to mean anything. */
    private const array MUST_BE_SIGNED = ['op_endpoint', 'claimed_id', 'identity', 'return_to', 'response_nonce'];

    public function __construct(private HttpClient $http)
    {
    }

    public function startUrl(string $origin, string $returnTo): string
    {
        return self::ENDPOINT . '?' . http_build_query([
            'openid.ns' => self::NS,
            'openid.mode' => 'checkid_setup',
            'openid.identity' => self::NS . '/identifier_select',
            'openid.claimed_id' => self::NS . '/identifier_select',
            'openid.realm' => $origin,
            'openid.return_to' => $returnTo,
        ]);
    }

    /**
     * The SteamID64 Steam vouches for, or null. The caller has checked its own nonce, which $returnTo contains.
     *
     * @param array<array-key, mixed> $query the callback's query; PHP turns the dots in its names into underscores
     */
    public function verify(array $query, string $returnTo): ?string
    {
        $field = static fn (string $name): string => is_string($query["openid_$name"] ?? null) ? $query["openid_$name"] : '';
        $signed = explode(',', $field('signed'));
        if (
            $field('mode') !== 'id_res'
            || $field('ns') !== self::NS
            || $field('op_endpoint') !== self::ENDPOINT
            || !hash_equals($returnTo, $field('return_to'))
            || $field('claimed_id') !== $field('identity')
            || array_diff(self::MUST_BE_SIGNED, $signed) !== []
            || !preg_match('#^https://steamcommunity\.com/openid/id/(\d{17})$#D', $field('claimed_id'), $m)
            || !SteamId::isValid($m[1])
        ) {
            return null;
        }
        // Only Steam can say whether the signature is its own, and it says so once per answer.
        $form = [
            'openid.ns' => self::NS,
            'openid.sig' => $field('sig'),
            'openid.signed' => $field('signed'),
            'openid.assoc_handle' => $field('assoc_handle'),
        ];
        foreach ($signed as $name) {
            $form["openid.$name"] = $field(str_replace('.', '_', $name));
        }
        $form['openid.mode'] = 'check_authentication';

        return preg_match('/^is_valid:true$/m', $this->http->fetch(self::ENDPOINT, $form)) === 1 ? $m[1] : null;
    }
}
