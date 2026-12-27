<?php

declare(strict_types=1);

namespace Tests\View;

use PHPUnit\Framework\TestCase;

/** Text that changes its font after it shows resizes the page. */
final class FontsTest extends TestCase
{
    public function testNoTextFontIsSwappedInLate(): void
    {
        $css = (string) file_get_contents(SP_ROOT . '/assets/css/fonts.css');
        self::assertSame(substr_count($css, '@font-face'), substr_count($css, 'font-display: optional;'));
    }

    public function testTheLayoutPreloadsWhatTheStylesheetsAskFor(): void
    {
        preg_match_all("#'(assets/[^']+\.woff2[^']*)'#", (string) file_get_contents(SP_ROOT . '/app/views/layouts/base.php'), $preloaded);
        self::assertNotEmpty($preloaded[1]);
        $asked = [];
        foreach (['assets/css', 'assets/vendor/bootstrap-icons'] as $folder) {
            foreach (glob(SP_ROOT . "/$folder/*.css") ?: [] as $file) {
                preg_match_all('#url\("([^"]+\.woff2[^"]*)"\)#', (string) file_get_contents($file), $urls);
                foreach ($urls[1] as $url) {
                    $asked[] = str_starts_with($url, '../') ? dirname($folder) . substr($url, 2) : "$folder/$url";
                }
            }
        }
        self::assertSame([], array_values(array_diff($preloaded[1], $asked)), 'Another address, even by its query, is a second download');
        foreach ($preloaded[1] as $font) {
            self::assertFileExists(SP_ROOT . '/' . strtok($font, '?'));
        }
    }
}
