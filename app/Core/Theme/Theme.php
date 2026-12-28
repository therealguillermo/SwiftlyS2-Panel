<?php

declare(strict_types=1);

namespace App\Core\Theme;

use App\Core\Access\Roles;
use App\Core\Settings;
use App\Core\Site\Site;

defined('SP_ROOT') || exit;

/**
 * The saved theme, served as /theme.css?v=<hash>. Compiling only joins strings, and the hash needs the result anyway,
 * so nothing is cached on disk; browsers keep the file for a year.
 */
final class Theme
{
    private ?string $css = null;

    public function __construct(
        private readonly Settings $settings,
        private readonly Roles $roles,
        private readonly Site $site,
        private readonly string $base,
    ) {
    }

    /**
     * A named preset is read from its definition, so a stored choice follows later changes to it.
     *
     * @return array{preset: string, tokens: array<string, string>}
     */
    public function current(): array
    {
        $saved = $this->settings->get('core', 'theme');
        $preset = is_array($saved) && is_string($saved['preset'] ?? null) ? $saved['preset'] : Presets::DEFAULT;
        if ($preset === 'custom' && is_array($saved) && is_array($saved['tokens'] ?? null)) {
            /** @var array<string, string> $tokens */
            $tokens = $saved['tokens'];

            return ['preset' => 'custom', 'tokens' => $tokens];
        }
        $preset = isset(Presets::all()[$preset]) ? $preset : Presets::DEFAULT;

        return ['preset' => $preset, 'tokens' => Presets::all()[$preset]['tokens']];
    }

    /** @param array<string, string> $tokens cleaned; ignored for a named preset */
    public function save(string $preset, array $tokens): void
    {
        $this->settings->set('core', 'theme', $preset === 'custom' ? ['preset' => 'custom', 'tokens' => $tokens] : ['preset' => $preset]);
        $this->css = null;
    }

    public function css(): string
    {
        if ($this->css === null) {
            $colours = array_map(static fn ($role): string => $role->color, $this->roles->all());
            $background = $this->site->get('background');
            $this->css = Compiler::compile(
                ($background === '' ? [] : ['--sp-bg-image' => $background]) + $this->current()['tokens'],
                $colours,
                $this->base,
            );
        }

        return $this->css;
    }

    /** Changes with the content, so browsers may keep the file for a year. */
    public function hash(): string
    {
        return sha1($this->css());
    }
}
