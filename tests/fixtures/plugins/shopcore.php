<?php

declare(strict_types=1);

// The ledger that ShopCore makes with Ledger.Persistence on, table => column => type (see PluginTestCase).
return [
    'shopcore_ledger' => ['Id' => 'id', 'TimestampUnixSeconds' => 'BIGINT', 'SteamId' => 'BIGINT', 'PlayerId' => 'INTEGER', 'PlayerName' => 'VARCHAR(255)', 'Action' => 'VARCHAR(255)', 'Amount' => 'DECIMAL(10,2)', 'BalanceAfter' => 'DECIMAL(10,2)', 'ItemId' => 'VARCHAR(255) NULL', 'ItemDisplayName' => 'VARCHAR(255) NULL'],
];
