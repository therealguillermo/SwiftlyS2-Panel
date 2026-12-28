<?php

declare(strict_types=1);

namespace Tests\View;

use App\Core\Module\Manifest;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RegexIterator;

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
    private function texts(string $file): array
    {
        return json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
    }

    public function testEveryKeyATemplateUsesHasEnglishText(): void
    {
        $core = $this->texts(SP_ROOT . '/app/lang/en.json');
        $missing = [];
        foreach ($this->templates() as $file => $source) {
            $module = preg_match('#^(.*/docs/examples/[a-z0-9]+)/#', $file, $m) ? $this->texts("$m[1]/lang/en.json") : [];
            preg_match_all('/\$t\(\'([a-z0-9.]+)\'(?! \.)/', $source, $m);
            $missing = [...$missing, ...array_diff($m[1], array_keys($core + $module))];
        }
        self::assertSame([], $missing);
    }

    public function testWhatTheCodeSaysIsInTheLanguageFile(): void
    {
        $core = $this->texts(SP_ROOT . '/app/lang/en.json');
        $wrong = [];
        foreach (new RegexIterator(new RecursiveIteratorIterator(new RecursiveDirectoryIterator(SP_ROOT)), '#^' . preg_quote(SP_ROOT, '#') . '/(?:app|modules|install|docs/examples)/(?!.*/views/).*\.php$#') as $file => $_) {
            $texts = $core + (preg_match('#^(.*/docs/examples/[a-z0-9]+)/#', $file, $m) ? $this->texts("$m[1]/lang/en.json") : []);
            // Where a message starts; up to the next comma or bracket it is a text, or a choice between two.
            preg_match_all(
                '/(?:new (?:Phrase|Refusal|UploadException|UpdateException)\(|notFound\(|HttpException\(\d+, |->phrase\(|->(?:ok|warn|fail)\(|flash: )([^,()]*)/',
                (string) file_get_contents($file),
                $starts,
            );
            foreach ($starts[1] as $start) {
                preg_match_all('/([?:=]=+ |\[)?\'([^\']*)\'|"([^"]*)"/', $start, $said, PREG_SET_ORDER);
                foreach ($said as $s) {
                    $text = $s[3] ?? $s[2];
                    if (($s[1] ?? '') === '' && !str_contains($text, '$') && !isset($texts[$text])) {
                        $wrong[] = "$file: $text";
                    }
                }
            }
        }
        self::assertSame([], $wrong);
    }

    public function testEveryModuleDescribesItselfInTheLanguageFile(): void
    {
        $core = $this->texts(SP_ROOT . '/app/lang/en.json');
        foreach (glob(SP_ROOT . '/{modules,docs/examples}/*', GLOB_BRACE | GLOB_ONLYDIR) ?: [] as $folder) {
            $m = Manifest::read($folder);
            $texts = $core + (is_file("$folder/lang/en.json") ? $this->texts("$folder/lang/en.json") : []);
            $said = [
                $m->name,
                $m->description,
                ...array_values($m->permissions),
                ...array_column($m->connections, 'label'),
                ...array_column($m->nav, 'label'),
                ...array_filter(array_column($m->settings, 'help')),
            ];
            foreach ($m->settings as $setting) {
                // The name that a setting has in the plugin's config is the same in every language.
                preg_match('/^[A-Z][A-Za-z]+(\.[A-Z][A-Za-z]+)*$/D', $setting['label']) === 1 || $said[] = $setting['label'];
            }
            self::assertSame([], array_values(array_diff($said, array_keys($texts))), $m->id);
        }
    }

    public function testEveryLanguageSaysEverythingEnglishDoes(): void
    {
        $values = static function (string $text): array {
            preg_match_all('/\{\w+\}/', $text, $m);
            sort($m[0]);

            return $m[0];
        };
        $english = $this->texts(SP_ROOT . '/app/lang/en.json');
        foreach (glob(SP_ROOT . '/app/lang/*.json') ?: [] as $file) {
            $texts = $this->texts($file);
            self::assertSame([[], []], [array_keys(array_diff_key($english, $texts)), array_keys(array_diff_key($texts, $english))], $file);
            foreach ($english as $key => $text) {
                self::assertSame($values($text), $values($texts[$key]), "$file: $key");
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
