<?php

declare(strict_types=1);

use App\Core\Db\Schema;

defined('SP_ROOT') || exit;

/** The core tables of POC §7.2. sp_server_meta and sp_shop_items come with their modules. */
return static function (Schema $schema): void {
    $schema->create('users', [
        'id' => 'id',
        'steam_id' => 'bigint', // SteamID64, signed like the plugins' columns
        'persona_name' => 'string:128 = ',
        'avatar_hash' => '?string:64',
        'locale' => '?string:10',
        'time_zone' => '?string:64',
        'profile_private' => 'bool = 0',
        'disabled' => 'bool = 0', // panel lockout, independent of game bans
        'created_at' => 'datetime',
        'last_login_at' => '?datetime',
        'last_login_ip' => '?string:45',
    ], unique: ['steam' => ['steam_id']]);

    $schema->create('roles', [
        'id' => 'id',
        'slug' => 'string:48',
        'name' => 'string:64',
        'color' => 'char:7 = #a5afbd',
        'weight' => 'int = 0', // the highest names the user
        'is_system' => 'bool = 0', // owner, player, guest: editable, not deletable
        'description' => '?string:255',
    ], unique: ['slug' => ['slug']]);

    $schema->create('role_permissions', [
        'role_id' => 'bigint',
        'kind' => 'string:8 = panel', // 'panel' or 'game'
        'permission' => 'string:128', // an exact key, prefix.*, or *
    ], ['role_id', 'kind', 'permission']);

    $schema->create('role_links', [ // automatic membership
        'id' => 'id',
        'role_id' => 'bigint',
        'source' => 'string:48',
        'value' => 'string:128 = ',
    ], indexes: ['role' => ['role_id']]);

    $schema->create('user_roles', [ // manual membership
        'user_id' => 'bigint',
        'role_id' => 'bigint',
        'granted_by' => '?bigint',
        'expires_at' => '?datetime',
        'created_at' => 'datetime',
    ], ['user_id', 'role_id']);

    $schema->create('settings', [
        'scope' => 'string:48', // 'core' or a module id
        'setting_key' => 'string:96',
        'value' => 'text', // JSON
        'updated_at' => 'datetime',
    ], ['scope', 'setting_key']);

    $schema->create('modules', [
        'id' => 'string:48',
        'enabled' => 'bool = 0',
        'version' => 'string:16',
        'installed_at' => 'datetime',
        'updated_at' => 'datetime',
    ], ['id']);

    $schema->create('audit_log', [
        'id' => 'id',
        'user_id' => '?bigint',
        'steam_id' => '?bigint',
        'action' => 'string:64',
        'target_type' => '?string:32',
        'target_id' => '?string:64',
        'details' => '?text', // JSON: before and after, connection, row ids
        'ip' => '?string:45',
        'created_at' => 'datetime',
    ], indexes: ['created' => ['created_at'], 'target' => ['target_type', 'target_id']]);

    $schema->create('sessions', [ // remember-me tokens; PHP sessions stay in files
        'id' => 'char:64', // SHA-256 of the token; the token itself is never stored
        'user_id' => 'bigint',
        'ip' => '?string:45',
        'user_agent' => '?string:255',
        'created_at' => 'datetime',
        'last_seen_at' => 'datetime',
        'expires_at' => 'datetime',
    ], ['id'], indexes: ['user' => ['user_id']]);

    $schema->create('steam_profiles', [ // names and avatars, refreshed daily
        'steam_id' => 'bigint',
        'persona_name' => 'string:128',
        'avatar_hash' => '?string:64',
        'fetched_at' => 'datetime',
    ], ['steam_id']);

    $schema->create('theme_presets', [
        'id' => 'id',
        'name' => 'string:64',
        'tokens' => 'text', // JSON
        'is_builtin' => 'bool = 0',
        'created_at' => 'datetime',
    ]);

    $schema->create('nav_links', [ // operator links: Discord, rules, store
        'id' => 'id',
        'area' => 'string:16', // 'public' or 'footer'
        'label' => 'string:64',
        'url' => 'string:255',
        'icon' => '?string:48',
        'weight' => 'int = 0',
        'new_tab' => 'bool = 0',
        'permission' => '?string:128',
    ]);

    $schema->create('cron_runs', [
        'task' => 'string:64',
        'last_run_at' => '?datetime',
        'last_status' => '?string:16',
        'last_error' => '?text',
    ], ['task']);
};
