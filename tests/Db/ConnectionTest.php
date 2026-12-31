<?php

declare(strict_types=1);

namespace Tests\Db;

use App\Core\Db\{Connection, DbException};
use PDOException;
use PHPUnit\Framework\Attributes\DataProvider;

final class ConnectionTest extends DatabaseTestCase
{
    private static function failure(string $state): DbException
    {
        $e = new PDOException('x');
        $e->errorInfo = [$state, 1213, 'x'];

        return new DbException('test', $e);
    }

    #[DataProvider('databases')]
    public function testATransactionRunsAgainAfterADeadlockOnly(string $uri): void
    {
        $db = $this->connect($uri);
        $db->execute('CREATE TABLE sptest_a (id INTEGER PRIMARY KEY)');
        $tries = 0;
        self::assertSame('done', $db->transaction(static function (Connection $db) use (&$tries): string {
            $db->insert('sptest_a', ['id' => 1]);
            if (++$tries < 3) {
                throw self::failure($tries === 1 ? '40001' : '40P01');
            }

            return 'done';
        }));
        self::assertSame([3, 1], [$tries, (int) $db->value('SELECT COUNT(*) FROM sptest_a')]);

        foreach ([['HY000', 1], ['40001', 10]] as [$state, $expected]) {
            $tries = 0;
            try {
                $db->transaction(static function () use (&$tries, $state): never {
                    $tries++;
                    throw self::failure($state);
                });
            } catch (DbException) {
                self::assertSame($expected, $tries, $state);
            }
        }
    }

    #[DataProvider('databases')]
    public function testADuplicateIsNotAnOutage(string $uri): void
    {
        $db = $this->connect($uri);
        $db->execute('CREATE TABLE sptest_a (id INTEGER PRIMARY KEY, name VARCHAR(9) NOT NULL)');
        $db->insert('sptest_a', ['id' => 1, 'name' => 'a']);
        foreach ([[['id' => 1, 'name' => 'b'], true], [['id' => 2, 'name' => null], false]] as [$row, $isDuplicate]) {
            try {
                $db->insert('sptest_a', $row);
                self::fail('It was stored');
            } catch (DbException $e) {
                self::assertSame($isDuplicate, $e->isDuplicate());
                self::assertFalse($e->isDeadlock());
            }
        }
    }
}
