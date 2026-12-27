<?php

declare(strict_types=1);

namespace Tests\Site;

use App\Core\Site\Pages;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Db\DatabaseTestCase;

final class PagesTest extends DatabaseTestCase
{
    #[DataProvider('databases')]
    public function testPagesAndLinksAreKept(string $uri): void
    {
        $pages = new Pages($this->migrated($uri), $this->tables());
        $rules = ['slug' => 'rules', 'title' => 'Rules 🔥', 'body' => "# Ą\n- 1", 'icon' => 'book-fill', 'menu' => 'footer', 'home' => 'narrow'];
        $id = $pages->save(null, $rules);
        self::assertEquals(['id' => $id] + $rules, $pages->find('rules'));
        self::assertSame($id, $pages->save($id, ['slug' => 'code', 'menu' => ''] + $rules));
        self::assertNull($pages->find('rules'));
        self::assertSame('', $pages->find($id)['menu'] ?? null);

        $link = ['area' => 'footer', 'label' => 'Discord', 'url' => 'https://discord.gg/x', 'icon' => 'discord', 'newTab' => true];
        $first = $pages->saveLink(null, $link);
        self::assertNotSame($first, $pages->saveLink(null, ['area' => 'public', 'newTab' => false] + $link));
        self::assertEquals(['id' => $first] + $link, $pages->links()[0]);

        $pages->delete($id);
        $pages->deleteLink($first);
        self::assertSame([[], 1], [$pages->all(), count($pages->links())]);
    }
}
