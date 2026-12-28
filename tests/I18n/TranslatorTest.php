<?php

declare(strict_types=1);

namespace Tests\I18n;

use App\Core\I18n\Translator;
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
        self::assertSame('c', $translator->get('c'));
        self::assertCount(1, glob("$folder/logs/*") ?: []);
        $translator->setLocale('zz');
        self::assertSame('en', $translator->locale());
        exec('rm -rf ' . escapeshellarg($folder));
    }
}
