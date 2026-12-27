<?php

declare(strict_types=1);

namespace App\Core\Theme;

use InvalidArgumentException;

defined('SP_ROOT') || exit;

/** The tokens a theme may set, and what each may hold. Anything else could smuggle CSS into every page. */
final class Tokens
{
    private const array FONTS = [
        '"Barlow Semi Condensed", "Arial Narrow", sans-serif',
        '"Noto Sans Variable", system-ui, sans-serif',
        'system-ui, sans-serif',
    ];

    /** @return array<string, array<string, string>> group => token => label */
    public static function editable(): array
    {
        $rarity = $rating = [];
        for ($i = 1; $i <= 10; $i++) {
            $rarity["--sp-rarity-$i"] = "Rarity $i";
        }
        for ($i = 0; $i <= 6; $i++) {
            $rating["--sp-rating-$i"] = $i * 5 . 'k+';
        }

        return [
            'brand' => ['--sp-accent' => 'Accent', '--sp-accent-strong' => 'Accent strong'],
            'signals' => ['--sp-gold' => 'Gold', '--sp-gold-deep' => 'Gold deep', '--sp-info' => 'Info', '--sp-success' => 'Success', '--sp-caution' => 'Caution', '--sp-danger' => 'Danger', '--sp-legend' => 'Legend'],
            'teams' => ['--sp-t' => 'Terrorist', '--sp-ct' => 'Counter-Terrorist'],
            'surfaces' => ['--sp-bg' => 'Page', '--sp-surface' => 'Surface', '--sp-surface-raised' => 'Raised', '--sp-surface-row' => 'Row', '--sp-surface-hover' => 'Hover', '--sp-edge' => 'Hairline', '--sp-tile' => 'Tile top', '--sp-tile-deep' => 'Tile foot', '--sp-tile-hover' => 'Tile hover'],
            'text' => ['--sp-text' => 'Text', '--sp-text-muted' => 'Muted', '--sp-text-faint' => 'Faint'],
            'rarity' => $rarity,
            'wear' => ['--sp-wear-fn' => 'Factory New', '--sp-wear-mw' => 'Minimal Wear', '--sp-wear-ft' => 'Field-Tested', '--sp-wear-ww' => 'Well-Worn', '--sp-wear-bs' => 'Battle-Scarred'],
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
     * @throws InvalidArgumentException naming the first token that is wrong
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
                $name === '--sp-bg-image' => $value === 'none' || preg_match('#^uploads/backgrounds/[A-Za-z0-9_-]+\.(webp|jpe?g|png)$#D', $value) === 1,
                default => false,
            };
            if (!$ok) {
                throw new InvalidArgumentException("The theme value $name is not valid.");
            }
            $clean[(string) $name] = isset($colours[$name]) ? strtolower($value) : $value;
        }

        return $clean;
    }
}
