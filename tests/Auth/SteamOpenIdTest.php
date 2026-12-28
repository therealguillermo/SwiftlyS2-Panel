<?php

declare(strict_types=1);

namespace Tests\Auth;

use App\Core\Auth\SteamOpenId;
use App\Core\Support\HttpClient;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SteamOpenIdTest extends TestCase
{
    private const string RETURN = 'https://panel.example.com/auth/steam/callback?nonce=abc';

    /** @var list<array<string, string>> */
    private array $sent = [];

    private function steam(string $answer): SteamOpenId
    {
        $sent = &$this->sent;

        return new SteamOpenId(new class ($answer, $sent) extends HttpClient {
            /** @param list<array<string, string>> $sent */
            public function __construct(private string $answer, private array &$sent)
            {
            }

            public function fetch(string $url, array $form = [], int $timeout = 10): string
            {
                $this->sent[] = $form;

                return $this->answer;
            }
        });
    }

    /** @return array<string, string> */
    private static function answer(): array
    {
        return [
            'nonce' => 'abc',
            'openid_ns' => 'http://specs.openid.net/auth/2.0',
            'openid_mode' => 'id_res',
            'openid_op_endpoint' => 'https://steamcommunity.com/openid/login',
            'openid_claimed_id' => 'https://steamcommunity.com/openid/id/76561198000000001',
            'openid_identity' => 'https://steamcommunity.com/openid/id/76561198000000001',
            'openid_return_to' => self::RETURN,
            'openid_response_nonce' => '2026-12-27T00:00:00Zxyz',
            'openid_assoc_handle' => '1234567890',
            'openid_signed' => 'signed,op_endpoint,claimed_id,identity,return_to,response_nonce,assoc_handle',
            'openid_sig' => 'c2ln',
        ];
    }

    public function testAcceptsWhatSteamConfirms(): void
    {
        self::assertSame(
            '76561198000000001',
            $this->steam("ns:http://specs.openid.net/auth/2.0\nis_valid:true\n")->verify(self::answer(), self::RETURN),
        );
        self::assertSame('check_authentication', $this->sent[0]['openid.mode']);
        self::assertSame(self::RETURN, $this->sent[0]['openid.return_to']);
    }

    public function testRefusesWhatSteamDoesNotConfirm(): void
    {
        self::assertNull($this->steam("is_valid:false\n")->verify(self::answer(), self::RETURN));
    }

    /** @return iterable<string, array{array<string, string>}> */
    public static function forgeries(): iterable
    {
        yield 'another site' => [[
            'openid_claimed_id' => 'https://evil.example/openid/id/76561198000000001',
            'openid_identity' => 'https://evil.example/openid/id/76561198000000001',
        ]];
        yield 'identity swapped' => [['openid_claimed_id' => 'https://steamcommunity.com/openid/id/76561198000000002']];
        yield 'text after the id' => [[
            'openid_claimed_id' => "https://steamcommunity.com/openid/id/76561198000000001\n",
            'openid_identity' => "https://steamcommunity.com/openid/id/76561198000000001\n",
        ]];
        yield 'made for another site' => [['openid_return_to' => 'https://other.example/callback']];
        yield 'claimed_id left unsigned' => [['openid_signed' => 'signed,op_endpoint,identity,return_to,response_nonce']];
        yield 'another provider' => [['openid_op_endpoint' => 'https://evil.example/login']];
        yield 'cancelled' => [['openid_mode' => 'cancel']];
    }

    /** @param array<string, string> $change */
    #[DataProvider('forgeries')]
    public function testRefusesForgeriesWithoutAskingSteam(array $change): void
    {
        self::assertNull($this->steam("is_valid:true\n")->verify($change + self::answer(), self::RETURN));
        self::assertSame([], $this->sent);
    }
}
