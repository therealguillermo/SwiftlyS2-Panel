<?php

declare(strict_types=1);

namespace Tests\Site;

use App\Core\Http\Router;
use App\Core\Site\{Address, Markup};
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MarkupTest extends TestCase
{
    /** @return iterable<string, array{string, string}> */
    public static function texts(): iterable
    {
        yield 'heading, line break, paragraph' => ["# Rules\nBe kind\nto all\n\nThanks", '<h2>Rules</h2><p>Be kind<br>to all</p><p>Thanks</p>'];
        yield 'list after a line' => ["No:\n- cheats\n- *spam*", '<p>No:</p><ul><li>cheats</li><li><em>spam</em></li></ul>'];
        yield 'numbered' => ["1. a\n2) b", '<ol><li>a</li><li>b</li></ol>'];
        yield 'one odd line keeps it text' => ["- a\nb", '<p>- a<br>b</p>'];
        yield 'marks' => ['**1 < 2** `!rs <b>` 2*3*4', '<p><strong>1 &lt; 2</strong> <code>!rs &lt;b&gt;</code> 2<em>3</em>4</p>'];
        yield 'elsewhere' => [
            '[D & C](https://x.example/*a*?b=1&c)',
            '<p><a href="https://x.example/*a*?b=1&amp;c" target="_blank" rel="noopener">D &amp; C</a></p>',
        ];
        yield 'here' => ['[Shop](/shop?category=VIP)', '<p><a href="/panel/shop?category=VIP">Shop</a></p>'];
        yield 'script stays text' => [
            '<script>x</script> [a](javascript:alert(1))',
            '<p>&lt;script&gt;x&lt;/script&gt; [a](javascript:alert(1))</p>',
        ];
        yield 'nothing' => [" \n\n ", ''];
    }

    #[DataProvider('texts')]
    public function testRenders(string $text, string $html): void
    {
        self::assertSame($html, (string) (new Markup(new Router('/panel')))->render($text));
    }

    public function testOnlyHarmlessAddressesAreAllowed(): void
    {
        foreach (['https://discord.gg/x', 'mailto:a@b.example', 'steam://connect/1.2.3.4:27015', '/', '/shop?category=VIP'] as $good) {
            self::assertTrue(Address::isAllowed($good), $good);
        }
        foreach (['', 'javascript:alert(1)', ' https://x.example', '//evil.example', '/\\evil.example', 'data:text/html,x', 'https://', "https://x\n", 'shop', '/' . str_repeat('a', 255)] as $bad) {
            self::assertFalse(Address::isAllowed($bad), $bad);
        }
        self::assertSame('/index.php?r=%2Fshop&category=VIP', Address::url('/shop?category=VIP', new Router('', false)));
    }
}
