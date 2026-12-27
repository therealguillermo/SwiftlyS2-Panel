<?php

declare(strict_types=1);

use App\Core\Db\Schema;

defined('SP_ROOT') || exit;

/** What the owner says about a server; the rest comes from Admins' own table (POC §7.2). */
return static function (Schema $schema): void {
    $schema->create('server_meta', [
        'server_guid' => 'string:36',
        'display_name' => 'string:96 = ',
        'mode' => 'string:32 = ',
        'sort_order' => 'int = 0', // 0 comes after those that have a place
        'hidden' => 'bool = 0',
        'query_host' => 'string:64 = ', // when the web host reaches it elsewhere than players do
    ], ['server_guid']);
};
