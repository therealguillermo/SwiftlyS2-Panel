<?php

declare(strict_types=1);

// The tables of VIPCore 1.2 after its last migration, table => column => type (see PluginTestCase). The key of
// vip_users is its primary key.
return [
    'vip_users' => ['account_id' => 'BIGINT', 'name' => 'VARCHAR(64)', 'lastvisit' => 'BIGINT', 'sid' => 'BIGINT', 'group' => 'VARCHAR(64)', 'expires' => 'BIGINT', 'granted' => 'BIGINT', 'unique' => ['account_id', 'sid', 'group']],
    'vip_servers' => ['serverId' => 'id', 'serverIp' => 'VARCHAR(45)', 'port' => 'INTEGER', 'GUID' => 'VARCHAR(36) NULL'],
];
