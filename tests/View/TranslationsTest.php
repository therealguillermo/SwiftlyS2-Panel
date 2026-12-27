<?php

declare(strict_types=1);

namespace Tests\View;

use PHPUnit\Framework\TestCase;

final class TranslationsTest extends TestCase
{
    /** @return array<string, string> file => its source, for the templates of the core and of every module */
    private function templates(): array
    {
        $files = [];
        foreach (['app/views/*.php', 'app/views/*/*.php', 'modules/*/views/*.php', 'docs/examples/*/views/*.php'] as $pattern) {
            array_push($files, ...(glob(SP_ROOT . "/$pattern") ?: []));
        }

        return array_combine($files, array_map(static fn (string $f): string => (string) file_get_contents($f), $files));
    }

    /** @return array<string, string> */
    private function english(string $folder): array
    {
        return json_decode((string) file_get_contents("$folder/en.json"), true, flags: JSON_THROW_ON_ERROR);
    }

    public function testEveryKeyATemplateUsesHasEnglishText(): void
    {
        $core = $this->english(SP_ROOT . '/app/lang');
        $missing = [];
        foreach ($this->templates() as $file => $source) {
            $module = preg_match('#^(.*/(?:modules|docs/examples)/[a-z0-9]+)/#', $file, $m) ? $this->english("$m[1]/lang") : [];
            preg_match_all('/\$t\(\'([a-z0-9.]+)\'(?! \.)/', $source, $m);
            $missing = [...$missing, ...array_diff($m[1], array_keys($core + $module))];
        }
        self::assertSame([], $missing);
    }

    public function testEveryLanguageSaysEverythingEnglishDoes(): void
    {
        $values = static function (string $text): array {
            preg_match_all('/\{\w+\}/', $text, $m);
            sort($m[0]);

            return $m[0];
        };
        $folders = [SP_ROOT . '/app/lang', ...(glob(SP_ROOT . '/modules/*/lang') ?: [])];
        foreach (glob(SP_ROOT . '/app/lang/*.json') ?: [] as $core) {
            foreach ($folders as $folder) {
                $file = "$folder/" . basename($core);
                self::assertFileExists($file);
                $texts = json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
                $english = $this->english($folder);
                self::assertSame([[], []], [array_keys(array_diff_key($english, $texts)), array_keys(array_diff_key($texts, $english))], $file);
                foreach ($english as $key => $text) {
                    self::assertSame($values($text), $values($texts[$key]), "$file: $key");
                }
            }
        }
    }

    public function testNoTemplateNeedsAnInlineStyleOrScript(): void
    {
        foreach ($this->templates() as $file => $source) {
            self::assertDoesNotMatchRegularExpression('/\sstyle="|<style|<script(?![^>]*\ssrc=)|\son[a-z]+="/', $source, $file);
        }
    }
}
