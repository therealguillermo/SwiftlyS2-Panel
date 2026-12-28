<?php

declare(strict_types=1);

namespace Modules\WeaponSkins;

use App\Core\Access\Permissions;
use App\Core\I18n\Phrase;
use App\Core\Module\ModuleSettings;

defined('SP_ROOT') || exit;

/**
 * Main.ItemPermissions of the plugin's config.jsonc, by the rule of its ItemPermissionService: "Enabled": false is for
 * nobody, an empty permission is for everyone, anything else is an in-game permission. The game checks again when it
 * loads a row, so a config that is out of date here never gives a player more than the server does.
 */
final readonly class ItemPermissions
{
    /** Souvenir is left out: the plugin has no column for it, so it is forgotten on the next reload. */
    public const array KEYS = [
        'WeaponSkins',
        'KnifeSkins',
        'GloveSkins',
        'Stickers',
        'Keychains',
        'Agents',
        'MusicKits',
        'Graffiti',
        'Patches',
        'Pins',
        'Nametag',
        'Wear',
        'Seed',
        'StatTrak',
    ];

    /**
     * @param array<string, ?string> $needs key => permission, '' for everyone, null for nobody
     * @param list<Phrase> $problems
     */
    private function __construct(public array $needs, public ?bool $syncsOnJoin, public array $problems)
    {
    }

    public static function of(ModuleSettings $settings): self
    {
        return self::fromConfig($settings->get('config'));
    }

    /** The whole file, its Main section or ItemPermissions alone. .NET reads keys in any case, so this does too. */
    public static function fromConfig(mixed $config): self
    {
        $config = is_array($config) ? $config : [];
        $main = self::section($config, 'Main') ?? $config;
        $items = self::section($main, 'ItemPermissions') ?? $main;
        $problems = [];
        $needs = array_fill_keys(self::KEYS, '');
        $found = 0;
        foreach (self::KEYS as $key) {
            $item = self::value($items, $key);
            if ($item === null) {
                continue;
            }
            $found++;
            // Before 0.11 an item was only its permission, and the plugin still reads that.
            $permission = is_array($item) ? self::value($item, 'Permission') ?? '' : $item;
            $enabled = is_array($item) ? self::value($item, 'Enabled') ?? true : true;
            if (!is_string($permission) || !is_bool($enabled)) {
                $problems[] = new Phrase('weaponskins.health.key', ['key' => $key]);
                $needs[$key] = null;
                continue;
            }
            $needs[$key] = $enabled ? trim($permission) : null;
        }
        if ($config !== [] && $found === 0) {
            $problems[] = new Phrase('weaponskins.health.nopermissions');
        }
        $backend = self::value($main, 'StorageBackend');
        if (is_string($backend) && $backend !== 'inherit') {
            $problems[] = new Phrase('weaponskins.health.backend', ['backend' => $backend]);
        }
        $sync = self::value($main, 'SyncFromDatabaseWhenPlayerJoin');

        return new self($needs, is_bool($sync) ? $sync : null, $problems);
    }

    /** @param list<string> $held the player's in-game permissions */
    public function allows(string $key, array $held): bool
    {
        $need = $this->needs[$key];

        return $need !== null && ($need === '' || Permissions::any($held, $need));
    }

    /**
     * @param array<array-key, mixed> $in
     * @return array<array-key, mixed>|null
     */
    private static function section(array $in, string $key): ?array
    {
        $value = self::value($in, $key);

        return is_array($value) ? $value : null;
    }

    /** @param array<array-key, mixed> $in */
    private static function value(array $in, string $key): mixed
    {
        foreach ($in as $name => $value) {
            if (strcasecmp((string) $name, $key) === 0) {
                return $value;
            }
        }

        return null;
    }
}
