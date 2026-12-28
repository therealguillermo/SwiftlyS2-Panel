<?php

declare(strict_types=1);

namespace Tests\View;

use App\Core\View\Engine;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class EngineTest extends TestCase
{
    private const string NAME = '<script>alert(1)</script>';

    private const string SAFE = '&lt;script&gt;alert(1)&lt;/script&gt;';

    private Engine $engine;

    protected function setUp(): void
    {
        $this->engine = new Engine(__DIR__ . '/../fixtures/views');
    }

    public function testEscapesAPlayerNameInThePageAndItsLayout(): void
    {
        self::assertSame(
            '<title>' . self::SAFE . "</title><p>" . self::SAFE . "</p>\n",
            str_replace("</title>\n", '</title>', $this->engine->render('page', ['name' => self::NAME])),
        );
    }

    public function testAFragmentLeavesTheLayoutOut(): void
    {
        self::assertStringStartsWith('<p>', $this->engine->render('page', ['name' => 'x'], fragment: true));
    }

    public function testAFailingTemplateSendsNothing(): void
    {
        $level = ob_get_level();
        try {
            $this->engine->render('broken');
            self::fail('No exception');
        } catch (RuntimeException) {
            self::assertSame($level, ob_get_level());
        }
    }
}
