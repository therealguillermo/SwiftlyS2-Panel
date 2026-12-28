<?php

declare(strict_types=1);

namespace App\Core\Theme;

use App\Core\I18n\{Phrase, Refusal};


defined('SP_ROOT') || exit;

/** The tokens a theme may set, and what each may hold. Anything else could smuggle CSS into every page. */
final class Tokens
{
    private const array FONTS = [
        '"Barlow Semi Condensed", "Arial Narrow", sans-serif',
        '"Noto Sans Variable", system-ui, sans-serif',
        'system-ui, sans-serif',
    ];

    /** @return array<string, array<string, string|Phrase>> group => token => label */
    public static function editable(): array
    {
        $rarity = $rating = [];
        for ($i = 1; $i <= 10; $i++) {
            $rarity["--sp-rarity-$i"] = new Phrase('theme.token.rarity', ['n' => $i]);
        }
        for ($i = 0; $i <= 6; $i++) {
            $rating["--sp-rating-$i"] = $i * 5 . 'k+';
        }

        return [
            'brand' => ['--sp-accent' => 'theme.token.accent', '--sp-accent-strong' => 'theme.token.accent-strong'],
            'signals' => [
                '--sp-gold' => 'theme.token.gold',
                '--sp-gold-deep' => 'theme.token.gold-deep',
                '--sp-info' => 'theme.token.info',
                '--sp-success' => 'theme.token.success',
                '--sp-caution' => 'theme.token.caution',
                '--sp-danger' => 'theme.token.danger',
                '--sp-legend' => 'theme.token.legend',
            ],
            'teams' => ['--sp-t' => 'theme.token.t', '--sp-ct' => 'theme.token.ct'],
            'surfaces' => [
                '--sp-bg' => 'theme.token.bg',
                '--sp-surface' => 'theme.token.surface',
                '--sp-surface-raised' => 'theme.token.surface-raised',
                '--sp-surface-row' => 'theme.token.surface-row',
                '--sp-surface-hover' => 'theme.token.surface-hover',
                '--sp-edge' => 'theme.token.edge',
                '--sp-tile' => 'theme.token.tile',
                '--sp-tile-deep' => 'theme.token.tile-deep',
                '--sp-tile-hover' => 'theme.token.tile-hover',
            ],
            'text' => [
                '--sp-text' => 'theme.token.text',
                '--sp-text-muted' => 'theme.token.text-muted',
                '--sp-text-faint' => 'theme.token.text-faint',
            ],
            'rarity' => $rarity,
            'wear' => [
                '--sp-wear-fn' => 'theme.token.wear-fn',
                '--sp-wear-mw' => 'theme.token.wear-mw',
                '--sp-wear-ft' => 'theme.token.wear-ft',
                '--sp-wear-ww' => 'theme.token.wear-ww',
                '--sp-wear-bs' => 'theme.token.wear-bs',
            ],
            'rating' => $rating,
        ];
    }

    /** @return array<string, string> panel.css's own values, which a theme starts from */
    public static function defaults(string $css): array
    {
        preg_match('/:root\s*\{(.*?)\n\}/s', $css, $root);
        preg_match_all('/(--sp-[a-z0-9-]+):\s*([^;]+);/', $root[1] ?? '', $m, PREG_SET_ORDER);

        return array_column($m, 2, 1);
    }

    /** @return list<string> */
    public static function fonts(): array
    {
        return self::FONTS;
    }

    /**
     * @param array<array-key, mixed> $tokens
     * @return array<string, string>
     * @throws Refusal naming the first token that is wrong
     */
    public static function clean(array $tokens): array
    {
        $colours = array_merge(...array_values(self::editable()));
        $clean = [];
        foreach ($tokens as $name => $value) {
            $value = is_string($value) ? trim($value) : '';
            $ok = match (true) {
                isset($colours[$name]) => preg_match('/^#[0-9a-f]{6}$/Di', $value) === 1,
                $name === '--sp-radius' => preg_match('/^(\d|1[0-2])px$/D', $value) === 1,
                $name === '--sp-radius-lg' => preg_match('/^(\d|1\d|20)px$/D', $value) === 1,
                $name === '--sp-shell-opacity' => preg_match('/^([6-9]\d|100)%$/D', $value) === 1,
                $name === '--sp-font-display' => in_array($value, self::FONTS, true),
                // A file of this panel, never another site's: the CSP would block that anyway.
                $name === '--sp-bg-image' => $value === 'none' || preg_match(
                    '#^uploads/backgrounds/[A-Za-z0-9_-]+\.(webp|jpe?g|png)$#D',
                    $value,
                ) === 1,
                default => false,
            };
            if (!$ok) {
                throw new Refusal('theme.badvalue', ['name' => (string) $name]);
            }
            $clean[(string) $name] = isset($colours[$name]) ? strtolower($value) : $value;
        }

        return $clean;
    }
}
