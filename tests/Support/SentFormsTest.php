<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Core\Http\{Request, Response};
use App\Core\Support\SentForms;
use PHPUnit\Framework\TestCase;
use Tests\Auth\MemorySession;

final class SentFormsTest extends TestCase
{
    /** @param array<string, string> $post */
    private static function form(array $post, string $path = '/bans/new'): Request
    {
        return new Request('POST', $path, post: $post);
    }

    public function testOnlyTheVerySameFormCountsAsSent(): void
    {
        $session = new MemorySession();
        $session->set('csrf', 'x');
        $forms = new SentForms($session);
        $sent = [SentForms::FIELD => $forms->id(), 'amount' => '100'];
        self::assertNull($forms->earlier(self::form($sent)));

        $forms->remember(self::form($sent), new Response('Amount is missing', 422));
        self::assertNull($forms->earlier(self::form($sent)), 'It was refused, so it may be sent again');

        $forms->remember(self::form($sent), Response::redirect('/bans/7'));
        self::assertSame('/bans/7', $forms->earlier(self::form($sent))?->headers['Location']);
        self::assertNull($forms->earlier(self::form(['amount' => '200'] + $sent)), 'Changed after going back');
        self::assertNull($forms->earlier(self::form($sent, '/comms/new')));
        self::assertNull($forms->earlier(self::form([SentForms::FIELD => $forms->id()] + $sent)), 'The same again from a new page');

        $plain = self::form(['amount' => '100']);
        $forms->remember($plain, Response::redirect('/'));
        self::assertNull($forms->earlier($plain), 'A script without the field is not held back');
    }

    public function testItKeepsTheLatestAndNothingAfterSigningOut(): void
    {
        $session = new MemorySession();
        $session->set('csrf', 'x');
        $forms = new SentForms($session);
        $first = self::form([SentForms::FIELD => 'first']);
        $forms->remember($first, Response::redirect('/'));
        for ($i = 0; $i < 50; $i++) {
            $forms->remember(self::form([SentForms::FIELD => "n$i"]), Response::redirect("/$i"));
        }
        self::assertNull($forms->earlier($first));
        self::assertNotNull($forms->earlier(self::form([SentForms::FIELD => 'n49'])));

        $session->destroy();
        $forms->remember($first, Response::redirect('/'));
        self::assertSame([], $session->data);
    }
}
