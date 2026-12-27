<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Core\Support\Jsonc;
use PHPUnit\Framework\TestCase;

final class JsoncTest extends TestCase
{
    public function testReadsDatabaseJsonc(): void
    {
        $text = <<<'J'
            {
              // the default
              "default_connection": "default", /* a
              block */
              "connections": {
                "default": "mysql://u:p,}//x@h/db", // trailing
              },
            }
            J;
        self::assertSame(['default_connection' => 'default', 'connections' => ['default' => 'mysql://u:p,}//x@h/db']], Jsonc::decode($text));
    }
}
