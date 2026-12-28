<?php

declare(strict_types=1);

namespace App\Core\I18n;

use App\Core\Support\Log;

defined('SP_ROOT') || exit;

/** app/lang/<locale>.json, and lang/<locale>.json of modules that bring their own, falling back to English (POC §17). */
final class Translator
{
    private const string FALLBACK = 'en';

    /** @var list<string> */
    private array $folders = [];

    /** @var array<string, array<string, string>> locale => key => text */
    private array $loaded = [];

    /** @var array<string, true> */
    private array $reported = [];

    public function __construct(string $coreFolder, private readonly Log $log, private string $locale = self::FALLBACK)
    {
        $this->folders[] = $coreFolder;
    }

    public function addFolder(string $folder): void
    {
        $this->folders[] = $folder;
        $this->loaded = [];
    }

    public function setLocale(string $locale): void
    {
        $this->locale = isset($this->available()[$locale]) ? $locale : self::FALLBACK;
    }

    public function locale(): string
    {
        return $this->locale;
    }

    /** @return array<string, string> locale => its own name */
    public function available(): array
    {
        $locales = [];
        foreach (glob("{$this->folders[0]}/*.json") ?: [] as $file) {
            $locale = basename($file, '.json');
            $locales[$locale] = $this->load($locale)['lang.name'] ?? $locale;
        }

        return $locales;
    }

    /** For names that come from plugins, of which a module knows only some. */
    public function has(string $key): bool
    {
        return isset($this->load($this->locale)[$key]) || isset($this->load(self::FALLBACK)[$key]);
    }

    /**
     * Text with {name} placeholders filled in. Not escaped: templates do that when they print it.
     *
     * @param array<string, string|int> $values
     */
    public function get(string $key, array $values = []): string
    {
        $text = $this->load($this->locale)[$key] ?? null;
        if ($text === null) {
            $text = $this->load(self::FALLBACK)[$key] ?? null;
            // A language may be half done, and a module may have fewer than the site: that is no fault worth a line each time.
            if ($text === null && !isset($this->reported[$key])) {
                $this->reported[$key] = true;
                $this->log->warning('i18n', "There is no text for $key.");
            }
            $text ??= $key;
        }

        return strtr($text, array_combine(array_map(static fn (string $k): string => '{' . $k . '}', array_keys($values)), array_map(strval(...), $values)));
    }

    /** @return array<string, string> */
    private function load(string $locale): array
    {
        if (!isset($this->loaded[$locale])) {
            $texts = [];
            foreach ($this->folders as $folder) {
                $json = is_file("$folder/$locale.json") ? json_decode((string) file_get_contents("$folder/$locale.json"), true) : [];
                $texts += is_array($json) ? array_filter($json, is_string(...)) : []; // core's keys win
            }
            $this->loaded[$locale] = $texts;
        }

        return $this->loaded[$locale];
    }
}
