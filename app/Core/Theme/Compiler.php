<?php

declare(strict_types=1);

namespace App\Core\Theme;

defined('SP_ROOT') || exit;

/** Turns tokens into CSS, with the few values CSS cannot derive by itself (POC §10.1). */
final class Compiler
{
    private const string INK = '#10171f';

    /**
     * @param array<string, string> $tokens already cleaned
     * @param array<int, string> $roleColours role id => #rrggbb, because pages may not use inline styles
     */
    public static function compile(array $tokens, array $roleColours = [], string $base = ''): string
    {
        $accent = $tokens['--sp-accent'] ?? Presets::all()[Presets::DEFAULT]['tokens']['--sp-accent'];
        if (($tokens['--sp-bg-image'] ?? 'none') !== 'none') {
            $tokens['--sp-bg-image'] = "url(\"$base/{$tokens['--sp-bg-image']}\")";
        }
        $tokens['--sp-on-accent'] = self::inkOn($accent);
        $tokens['--bs-primary'] = $accent;
        $tokens['--bs-primary-rgb'] = implode(',', self::rgb($accent));

        $css = ":root,\n[data-bs-theme=\"dark\"] {\n";
        foreach ($tokens as $name => $value) {
            $css .= "  $name: $value;\n";
        }
        $css .= "}\n";
        foreach ($roleColours as $id => $colour) {
            $css .= ".role-$id { --c: $colour; }\n";
        }

        return $css . "[class*=\"role-\"].role-name { color: var(--c); }\n";
    }

    /** Dark or white text on a solid colour, whichever reads better. */
    public static function inkOn(string $colour): string
    {
        return self::contrast($colour, self::INK) >= self::contrast($colour, '#ffffff') ? self::INK : '#ffffff';
    }

    /** WCAG 2.1 contrast ratio, 1 to 21. */
    public static function contrast(string $a, string $b): float
    {
        $pair = [self::luminance($a), self::luminance($b)];

        return (max($pair) + 0.05) / (min($pair) + 0.05);
    }

    private static function luminance(string $hex): float
    {
        [$r, $g, $b] = array_map(static function (int $v): float {
            $v /= 255;

            return $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
        }, self::rgb($hex));

        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
    }

    /** @return array{int, int, int} */
    private static function rgb(string $hex): array
    {
        $n = (int) hexdec(substr($hex, 1, 6));

        return [($n >> 16) & 255, ($n >> 8) & 255, $n & 255];
    }
}
