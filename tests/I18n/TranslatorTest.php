<?php

declare(strict_types=1);

namespace Tests\I18n;

use App\Core\I18n\{Phrase, Translator};
use App\Core\Support\Log;
use PHPUnit\Framework\TestCase;

final class TranslatorTest extends TestCase
{
    public function testAHalfDoneLanguageFallsBackToEnglishWithoutFillingTheLog(): void
    {
        $folder = sys_get_temp_dir() . '/sp-lang-' . bin2hex(random_bytes(4));
        mkdir("$folder/logs", recursive: true);
        file_put_contents("$folder/en.json", '{"lang.name": "English", "a": "One {n}", "b": "Two"}');
        file_put_contents("$folder/xx.json", '{"lang.name": "Xish", "a": "Ein {n}"}');
        $translator = new Translator($folder, new Log("$folder/logs"));
        self::assertSame(['en' => 'English', 'xx' => 'Xish'], $translator->available());
        $translator->setLocale('xx');
        self::assertSame(['Ein 1', 'Two'], [$translator->get('a', ['n' => 1]), $translator->get('b')]);
        self::assertSame([], glob("$folder/logs/*"));
        self::assertSame('c.d', $translator->get('c.d'));
        self::assertCount(1, glob("$folder/logs/*") ?: []);
        self::assertSame('Plain words of a module, 100% {n}.', $translator->get('Plain words of a module, 100% {n}.'));
        self::assertSame('Two', $translator->get(new Phrase('b')), 'English where the language has nothing');
        self::assertSame(
            'Ein Ein 7, b',
            $translator->get('a', ['n' => [new Phrase('a', ['n' => 7]), 'b']]),
            'A phrase inside is translated, a player\'s text is not',
        );
        self::assertCount(1, glob("$folder/logs/*") ?: []);
        self::assertStringNotContainsString('Plain words', (string) file_get_contents((glob("$folder/logs/*") ?: [''])[0]));
        $translator->setLocale('zz');
        self::assertSame('en', $translator->locale());
        exec('rm -rf ' . escapeshellarg($folder));
    }
}
