<?php

declare(strict_types=1);

use App\Core\Db\Schema;

defined('SP_ROOT') || exit;

/** The owner's own pages, such as rules: opened from a menu, shown on the home page, or both. */
return static function (Schema $schema): void {
    $schema->create('pages', [
        'id' => 'id',
        'slug' => 'string:48',
        'title' => 'string:64',
        'body' => 'text',
        'icon' => 'string:48 = ',
        'menu' => 'string:16 = ', // 'public', 'footer' or none
        'home_size' => 'string:8 = ', // wide, narrow or full; '' is not on the home page
        'updated_at' => 'datetime',
    ], unique: ['slug' => ['slug']]);
};
