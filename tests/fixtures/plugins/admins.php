<?php

declare(strict_types=1);

// The tables of Admins 1.0.1 after its last migration, table => column => type (see PluginTestCase).
$punishment = [
    'Id' => 'id', 'SteamId64' => 'BIGINT', 'PlayerName' => 'VARCHAR(255)', 'PlayerIp' => 'VARCHAR(255)', 'ExpiresAt' => 'BIGINT', 'Length' => 'BIGINT',
    'Reason' => 'VARCHAR(255)', 'AdminSteamId64' => 'BIGINT', 'AdminName' => 'VARCHAR(255)', 'Server' => 'VARCHAR(255)', 'CreatedAt' => 'BIGINT', 'UpdatedAt' => 'BIGINT', 'Status' => 'INTEGER',
];

return [
    'servers' => ['Id' => 'id', 'IP' => 'VARCHAR(45)', 'Port' => 'INTEGER', 'Hostname' => 'VARCHAR(255)', 'GUID' => 'VARCHAR(255)', 'LastSeenAt' => 'BIGINT'],
    'groups' => ['Id' => 'id', 'Name' => 'VARCHAR(100)', 'Permissions' => 'TEXT', 'Servers' => 'TEXT', 'Immunity' => 'INTEGER'],
    'admins' => ['Id' => 'id', 'SteamId64' => 'BIGINT', 'Username' => 'VARCHAR(255)', 'Permissions' => 'TEXT', 'Groups' => 'TEXT', 'Immunity' => 'INTEGER', 'Servers' => 'TEXT'],
    'bans' => $punishment + ['BanType' => 'INTEGER', 'GlobalBan' => 'BOOLEAN'],
    'sanctions' => $punishment + ['SanctionType' => 'INTEGER', 'SanctionKind' => 'INTEGER', 'GlobalSanction' => 'BOOLEAN'],
    'player_sessions' => ['Id' => 'id', 'SteamId64' => 'BIGINT', 'PlayerName' => 'VARCHAR(128)', 'PlayerIp' => 'VARCHAR(64)', 'Server' => 'VARCHAR(64)', 'ConnectedAt' => 'BIGINT', 'LastSeenAt' => 'BIGINT', 'DisconnectedAt' => 'BIGINT'],
    'ip_ban_exclusions' => ['Id' => 'id', 'SteamId64' => 'BIGINT', 'PlayerName' => 'VARCHAR(128)', 'AdminSteamId64' => 'BIGINT', 'AdminName' => 'VARCHAR(128)', 'CreatedAt' => 'BIGINT'],
];
