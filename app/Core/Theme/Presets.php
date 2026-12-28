<?php

declare(strict_types=1);

namespace App\Core\Theme;

defined('SP_ROOT') || exit;

/** The mockups' presets. Each carries a whole surface family, so none leaves another's surfaces behind. */
final class Presets
{
    public const string DEFAULT = 'cs2';

    private const array SLATE = [
        '--sp-bg' => '#131d27', '--sp-surface' => '#0f1720', '--sp-surface-raised' => '#172230', '--sp-surface-row' => '#1d2936',
        '--sp-surface-hover' => '#263649', '--sp-edge' => '#2e3d4e', '--sp-tile' => '#1e2a38', '--sp-tile-deep' => '#19232f', '--sp-tile-hover' => '#27364a',
    ];

    private const array INK = [
        '--sp-bg' => '#08090a', '--sp-surface' => '#0b0e13', '--sp-surface-raised' => '#141a24', '--sp-surface-row' => '#161d27',
        '--sp-surface-hover' => '#222c3a', '--sp-edge' => '#2a3443', '--sp-tile' => '#1c2431', '--sp-tile-deep' => '#0f141b', '--sp-tile-hover' => '#283346',
    ];

    /** @return array<string, array{label: string, note: string, tokens: array<string, string>}> */
    public static function all(): array
    {
        $accent = static fn (string $accent, string $strong): array => ['--sp-accent' => $accent, '--sp-accent-strong' => $strong];

        return [
            'cs2' => ['label' => 'theme.preset.cs2', 'note' => 'theme.preset.cs2.note', 'tokens' => self::SLATE + $accent('#f0953a', '#ffbd7a')],
            'cs2blue' => [
                'label' => 'theme.preset.cs2blue',
                'note' => 'theme.preset.cs2blue.note',
                'tokens' => self::SLATE + $accent('#82d8ff', '#bde9ff'),
            ],
            'locker' => [
                'label' => 'theme.preset.locker',
                'note' => 'theme.preset.locker.note',
                'tokens' => ['--sp-bg' => '#090b0f'] + self::INK + $accent('#ff8a1f', '#ffb066'),
            ],
            'swiftly' => [
                'label' => 'theme.preset.swiftly',
                'note' => 'theme.preset.swiftly.note',
                'tokens' => self::INK + $accent('#00feed', '#8ffff6'),
            ],
            'pink' => ['label' => 'theme.preset.pink', 'note' => 'theme.preset.pink.note', 'tokens' => self::SLATE + $accent('#f8a8d8', '#ffc4e6')],
            'emerald' => ['label' => 'theme.preset.emerald', 'note' => '', 'tokens' => self::SLATE + $accent('#3fdc8a', '#8af0bd')],
            'crimson' => ['label' => 'theme.preset.crimson', 'note' => '', 'tokens' => self::SLATE + $accent('#ff4655', '#ff8a94')],
        ];
    }
}
