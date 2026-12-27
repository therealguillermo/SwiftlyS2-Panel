<?php

declare(strict_types=1);

namespace Tests\Theme;

use App\Core\Theme\{Compiler, Presets, Tokens};
use App\Core\View\Layout;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class ThemeTest extends TestCase
{
    public function testEveryPresetIsValidAndReadable(): void
    {
        foreach (Presets::all() as $id => $preset) {
            self::assertEquals($preset['tokens'], Tokens::clean($preset['tokens']), $id);
            $accent = $preset['tokens']['--sp-accent'];
            self::assertGreaterThanOrEqual(4.5, Compiler::contrast(Compiler::inkOn($accent), $accent), $id);
        }
        self::assertSame('#090b0f', Presets::all()['locker']['tokens']['--sp-bg']);
        self::assertSame(21.0, Compiler::contrast('#000000', '#ffffff'));
    }

    public function testDefaultsComeFromPanelCss(): void
    {
        $defaults = Tokens::defaults((string) file_get_contents(SP_ROOT . '/assets/css/panel.css'));
        foreach (array_merge(...array_values(Tokens::editable())) as $token => $label) {
            self::assertMatchesRegularExpression('/^#[0-9a-f]{6}$/', $defaults[$token] ?? '', "$token ($label)");
        }
    }

    public function testRefusesValuesThatCouldCarryCss(): void
    {
        foreach ([
            ['--sp-accent' => 'red;} body{display:none'],
            ['--sp-bg-image' => 'url(https://evil.example/x.png)'],
            ['--sp-bg-image' => 'uploads/backgrounds/../../config/config.php'],
            ['--sp-font-display' => 'x"; } * { color: red'],
            ['color' => '#ffffff'],
        ] as $tokens) {
            try {
                Tokens::clean($tokens);
                self::fail(json_encode($tokens) ?: '');
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function testPanelsNeverLeaveAGap(): void
    {
        self::assertSame([7, 5, 5, 7, 12, 12], Layout::spans(['wide', 'narrow', 'narrow', 'wide', 'wide', 'full']));
        self::assertSame([5, 7], array_slice(Layout::spans(['narrow', 'narrow', 'wide']), 1));
        self::assertSame(['nav' => 'top', 'width' => 'fixed', 'order' => ['nav' => ['home']], 'hidden' => ['landing.widgets' => ['hero']], 'names' => ['shop.index' => 'Store']], Layout::clean([
            'nav' => 'x',
            'order' => ['nav' => ['home', 'home', '<b>', 3], 7 => []],
            'hidden' => ['landing.widgets' => ['hero', '"'], 'x"' => ['home']],
            'names' => ['shop.index' => ' Store ', 'home' => ' ', '<b>' => 'x', 'skins' => ['x']],
        ]));
    }
}
