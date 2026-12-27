<?php

declare(strict_types=1);

// The table of Economy 2.0, table => column => type (see PluginTestCase).
return [
    'balance' => ['id' => 'id', 'steam_id' => 'BIGINT', 'wallet_kind' => 'VARCHAR(255)', 'balance' => 'DECIMAL(18,2)', 'created_at' => 'TIMESTAMP', 'updated_at' => 'TIMESTAMP', 'unique' => ['steam_id', 'wallet_kind']],
];
