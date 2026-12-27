<?php

declare(strict_types=1);

namespace Tests\View;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

final class TranslationsTest extends TestCase
{
    public function testEveryKeyATemplateUsesHasEnglishText(): void
    {
        $english = json_decode((string) file_get_contents(SP_ROOT . '/app/lang/en.json'), true, flags: JSON_THROW_ON_ERROR);
        $missing = [];
        /** @var SplFileInfo $file */
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(SP_ROOT . '/app/views', RecursiveDirectoryIterator::SKIP_DOTS)) as $file) {
            preg_match_all('/\$t\(\'([a-z.]+)\'/', (string) file_get_contents($file->getPathname()), $m);
            $missing = [...$missing, ...array_diff($m[1], array_keys($english))];
        }
        self::assertSame([], $missing);
    }

    public function testNoTemplateNeedsAnInlineStyleOrScript(): void
    {
        /** @var SplFileInfo $file */
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(SP_ROOT . '/app/views', RecursiveDirectoryIterator::SKIP_DOTS)) as $file) {
            self::assertDoesNotMatchRegularExpression('/\sstyle="|<style|<script(?![^>]*\ssrc=)|\son[a-z]+="/', (string) file_get_contents($file->getPathname()), $file->getFilename());
        }
    }
}
