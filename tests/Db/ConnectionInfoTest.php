<?php

declare(strict_types=1);

namespace Tests\Db;

use App\Core\Db\{ConnectionInfo, Dialect};
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class ConnectionInfoTest extends TestCase
{
    public function testReadsBothFormsOfDatabaseJsonc(): void
    {
        $uri = ConnectionInfo::parse('mysql://panel:p@s/s%40:x@10.0.0.5:3307/swiftlys2');
        $object = ConnectionInfo::parse([
            'driver' => 'mysql',
            'host' => '10.0.0.5',
            'port' => 3307,
            'database' => 'swiftlys2',
            'user' => 'panel',
            'pass' => 'p@s/s%40:x',
        ]);
        self::assertEquals($object, $uri);
        self::assertSame(5432, ConnectionInfo::parse('postgresql://a:b@h/db')->port);
        self::assertSame(Dialect::Sqlite, ConnectionInfo::parse('sqlite://storage/panel.db')->dialect);
    }

    public function testRefusesIdentifiersThatAreNotPlainNames(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Dialect::MySql->quote('bans`; DROP TABLE bans; --');
    }
}
